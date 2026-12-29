<?php
namespace BmContent\Plugins\BmBackup\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/** Xuất database ra SQL qua nhiều lượt truy cập. Mỗi câu lệnh nằm trên đúng một dòng để bộ cài đọc tiếp được từ giữa file */
class DatabaseDumper
{
    /** Dữ liệu tạm của website cũ, sang website mới chỉ cần bảng trống */
    const EMPTY = ['jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks', 'sessions'];

    const ROWS = 200;
    const STATEMENT = 262144;

    protected PDO $pdo;
    protected string $timezone;
    protected bool $stringify;

    public function __construct()
    {
        $this->pdo = DB::connection()->getPdo();
        // Giờ của cột TIMESTAMP tính theo UTC ở cả hai đầu, vì hai máy chủ có thể khác múi giờ
        $this->timezone = $this->pdo->query('SELECT @@session.time_zone')->fetchColumn();
        $this->pdo->exec("SET time_zone = '+00:00'");
        $this->stringify = (bool) $this->pdo->getAttribute(PDO::ATTR_STRINGIFY_FETCHES);
        $this->pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
    }

    public function close(): void
    {
        $this->pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, $this->stringify);
        $this->pdo->exec('SET time_zone = ' . $this->pdo->quote($this->timezone));
    }

    /** Tên bảng trước, view sau vì view cần bảng có sẵn */
    public function tables(): array
    {
        $tables = $this->pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
        usort($tables, fn ($a, $b) => [$a[1] === 'VIEW', $a[0]] <=> [$b[1] === 'VIEW', $b[0]]);

        return array_map(fn ($row) => ['name' => $row[0], 'view' => $row[1] === 'VIEW'], $tables);
    }

    public function structure(array $table): string
    {
        $name = $this->id($table['name']);
        $row = $this->pdo->query("SHOW CREATE TABLE {$name}")->fetch(PDO::FETCH_NUM);
        $sql = $table['view']
            // Người tạo view ở máy chủ cũ không tồn tại ở máy chủ mới
            ? preg_replace('/\sDEFINER=\S+|\sSQL SECURITY DEFINER/', '', $row[1])
            : $row[1];

        // Ngắt dòng bên trong chuỗi đã được MySQL viết thành \n, nên chỉ còn ngắt dòng trình bày
        return 'DROP ' . ($table['view'] ? 'VIEW' : 'TABLE') . " IF EXISTS {$name};\n" . str_replace(["\r", "\n"], ['', ' '], $sql) . ";\n";
    }

    /**
     * Ghi một lô dòng. $cursor là khóa chính cuối cùng (hoặc số dòng đã qua), null là bắt đầu.
     * Trả về vị trí tiếp theo, null khi hết bảng.
     */
    public function rows($file, array $table, $cursor)
    {
        if ($table['view'] || in_array($table['name'], self::EMPTY, true)) return null;

        $name = $this->id($table['name']);
        $columns = $keys = [];
        foreach ($this->pdo->query("SHOW COLUMNS FROM {$name}")->fetchAll(PDO::FETCH_ASSOC) as $column) {
            if ($column['Key'] === 'PRI') $keys[] = $column;
            // Cột tự tính thì database mới tự tính lại
            if (str_contains($column['Extra'], 'GENERATED') && !str_contains($column['Extra'], 'DEFAULT_GENERATED')) continue;
            $columns[$column['Field']] = (bool) preg_match('/^(bit|binary|varbinary|\w*blob|geometry|point|linestring|polygon)/i', $column['Type']);
        }

        $byKey = count($keys) === 1 && preg_match('/^(\w*int|(var)?char)/i', $keys[0]['Type']) && isset($columns[$keys[0]['Field']]);
        $list = implode(', ', array_map([$this, 'id'], array_keys($columns)));
        $sql = "SELECT {$list} FROM {$name}";
        if ($byKey) {
            $key = $this->id($keys[0]['Field']);
            $sql .= ($cursor === null ? '' : " WHERE {$key} > " . $this->pdo->quote($cursor)) . " ORDER BY {$key} LIMIT " . self::ROWS;
        } else {
            $order = implode(', ', array_map(fn ($c) => $this->id($c['Field']), $keys)) ?: $list;
            $sql .= " ORDER BY {$order} LIMIT " . (int) $cursor . ', ' . self::ROWS;
        }
        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $head = "INSERT INTO {$name} ({$list}) VALUES ";
        $buffer = '';
        foreach ($rows as $row) {
            $values = [];
            foreach ($row as $column => $value) {
                $values[] = $value === null ? 'NULL' : ($columns[$column] ? ($value === '' ? "''" : '0x' . bin2hex($value)) : $this->pdo->quote($value));
            }
            $values = '(' . implode(',', $values) . ')';
            if ($buffer !== '' && strlen($buffer) + strlen($values) > self::STATEMENT) {
                $this->write($file, $buffer . ";\n");
                $buffer = '';
            }
            $buffer .= ($buffer === '' ? $head : ',') . $values;
        }
        if ($buffer !== '') $this->write($file, $buffer . ";\n");

        if (count($rows) < self::ROWS) return null;

        return $byKey ? end($rows)[$keys[0]['Field']] : (int) $cursor + self::ROWS;
    }

    protected function id(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    public function write($file, string $data): void
    {
        if (fwrite($file, $data) !== strlen($data)) throw new RuntimeException('Không ghi được database ra file. Có thể ổ đĩa đã đầy.');
    }
}

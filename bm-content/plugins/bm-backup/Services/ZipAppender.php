<?php
namespace BmContent\Plugins\BmBackup\Services;

if (!defined('LARAVEL_START')) {
    http_response_code(403);
    exit('403 Forbidden');
}

use RuntimeException;

/**
 * Ghi ZIP nối tiếp qua nhiều lượt truy cập. ZipArchive phải chép lại cả file mỗi lần mở để thêm,
 * nên website lớn càng về sau càng chậm và dễ quá giờ của hosting.
 */
class ZipAppender
{
    const MAX = 0xFFFFFFFF;

    /** Đã nén sẵn, nén lại chỉ tốn thời gian */
    const STORED = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'mp4', 'webm', 'mov', 'mp3', 'ogg', 'zip', 'gz', 'rar', '7z', 'woff', 'woff2', 'pdf', 'docx', 'xlsx', 'pptx'];

    protected $zip;
    protected $index;

    /** Cắt về đúng chỗ đã ghi xong lần trước, phần ghi dở bị bỏ */
    public function __construct(string $path, public int $size = 0, public int $indexSize = 0, public int $count = 0)
    {
        $this->zip = @fopen($path, 'c+b');
        $this->index = @fopen($path . '.index', 'c+b');
        if (!$this->zip || !$this->index) {
            throw new RuntimeException('Không tạo được file ZIP. Hãy kiểm tra quyền ghi của thư mục storage.');
        }
        foreach ([[$this->zip, $size], [$this->index, $indexSize]] as [$file, $offset]) {
            ftruncate($file, $offset);
            fseek($file, $offset);
        }
    }

    /** Trả về lý do nếu không đọc được file, null nếu đã thêm */
    public function addFile(string $source, string $name): ?string
    {
        $size = @filesize($source);
        if ($size === false) return 'không còn tồn tại';
        if ($size >= self::MAX) return 'lớn hơn 4 GB';

        $input = @fopen($source, 'rb');
        if (!$input) return 'không đọc được';

        $method = in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::STORED, true) ? 0 : 8;
        $time = @filemtime($source) ?: time();
        $start = $this->size;

        // Chưa biết CRC và dung lượng nén, ghi tạm rồi quay lại điền
        $this->write($this->zip, $this->localHeader($name, $method, $time, 0, 0, 0));

        $crc = hash_init('crc32b');
        $deflate = $method ? deflate_init(ZLIB_ENCODING_RAW, ['level' => 6]) : null;
        $raw = $packed = 0;
        while (!feof($input)) {
            $chunk = fread($input, 1048576);
            if ($chunk === false) break;
            $raw += strlen($chunk);
            hash_update($crc, $chunk);
            if ($deflate) $chunk = deflate_add($deflate, $chunk, ZLIB_NO_FLUSH);
            $packed += $this->write($this->zip, $chunk);
        }
        fclose($input);
        if ($deflate) $packed += $this->write($this->zip, deflate_add($deflate, '', ZLIB_FINISH));
        $crc = hexdec(hash_final($crc));

        fseek($this->zip, $start);
        $header = $this->localHeader($name, $method, $time, $crc, $packed, $raw);
        $this->write($this->zip, $header);
        fseek($this->zip, 0, SEEK_END);
        $this->size = $start + strlen($header) + $packed;

        // Vị trí quá 4 GB thì ghi trong trường mở rộng ZIP64
        $far = $start >= self::MAX;
        $extra = $far ? pack('vvP', 1, 8, $start) : '';
        $this->indexSize += $this->write($this->index, pack('VvvvvvvVVVvvvvvVV',
            0x02014b50, 0x0300 | ($far ? 45 : 20), $far ? 45 : 20, 0x0800, $method, ...$this->dosTime($time), ...[$crc, $packed, $raw,
            strlen($name), strlen($extra), 0, 0, 0, 0100644 << 16, $far ? self::MAX : $start]) . $name . $extra);
        $this->count++;

        return null;
    }

    /** Ghi mục lục ở cuối. Trả về dung lượng file ZIP */
    public function finish(string $path): int
    {
        $start = $this->size;
        fseek($this->index, 0);
        if (stream_copy_to_stream($this->index, $this->zip) !== $this->indexSize) {
            throw new RuntimeException('Không ghi được mục lục của file ZIP. Có thể ổ đĩa đã đầy.');
        }

        $end = '';
        if ($start >= self::MAX || $this->indexSize >= self::MAX || $this->count >= 0xFFFF) {
            $end = pack('VPvvVVPPPP', 0x06064b50, 44, 45, 45, 0, 0, $this->count, $this->count, $this->indexSize, $start)
                . pack('VVPV', 0x07064b50, 0, $start + $this->indexSize, 1);
        }
        $count = min($this->count, 0xFFFF);
        $this->write($this->zip, $end . pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count,
            min($this->indexSize, self::MAX), min($start, self::MAX), 0));

        $this->close();
        @unlink($path . '.index');
        clearstatcache();

        return filesize($path);
    }

    public function close(): void
    {
        fclose($this->zip);
        fclose($this->index);
    }

    protected function localHeader(string $name, int $method, int $time, int $crc, int $packed, int $raw): string
    {
        return pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $method, ...$this->dosTime($time), ...[$crc, $packed, $raw, strlen($name), 0]) . $name;
    }

    protected function dosTime(int $time): array
    {
        $d = getdate(max($time, 315619200));

        return [$d['hours'] << 11 | $d['minutes'] << 5 | $d['seconds'] >> 1, ($d['year'] - 1980) << 9 | $d['mon'] << 5 | $d['mday']];
    }

    protected function write($file, string $data): int
    {
        if ($data !== '' && fwrite($file, $data) !== strlen($data)) {
            throw new RuntimeException('Không ghi được file ZIP. Có thể ổ đĩa đã đầy.');
        }

        return strlen($data);
    }
}

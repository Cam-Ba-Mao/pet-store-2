<?php if (empty($orders) || $orders->isEmpty()): ?>
    <div id="notification-body-empty">Không có đơn hàng nào.</div>
<?php else: ?>
    <div class="notification-body">
        <ul>
            <?php foreach ($orders as $order): ?>
                <li class="notification-item">
                    <div class="notification-item-header">
                        <div class="notification-item-title">
                            Đơn #<?= htmlspecialchars($order->order_code) ?> — 
                            <strong><?= number_format($order->total, 0, ',', '.') ?>₫</strong>
                        </div>
                        <div class="notification-item-date">
                            <?= date('d/m/Y H:i', strtotime($order->created_at)) ?>
                        </div>
                    </div>

                    <div class="notification-item-text">
                        <div class="order-summary">
                            <p><strong>Trạng thái:</strong> 
                                <?php
                                $statusLabels = [
                                    'pending' => 'Chờ xử lý',
                                    'processing' => 'Đang vận chuyển',
                                    'completed' => 'Hoàn thành',
                                    'cancelled' => 'Đã hủy',
                                ];
                                echo $statusLabels[$order->status] ?? ucfirst($order->status);
                                ?>
                            </p>
                            <p><strong>Phương thức thanh toán:</strong> <?= $order->paymentMethod->name ?? 'Không rõ' ?></p>
                        </div>

                        <!-- Danh sách sản phẩm trong đơn -->
                        <div class="order-items">
                            <table class="table table-sm bm-order-table">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;"></th>
                                        <th>Sản phẩm</th>
                                        <th>Số lượng</th>
                                        <th>Giá</th>
                                        <th>Tổng</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order->items as $item): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($item->product->thumbnail)): ?>
                                                    <img src="<?= upload_url(htmlspecialchars($item->product->thumbnail)) ?>" alt="<?= htmlspecialchars($item->product_title) ?>" style="width:50px;height:50px;object-fit:cover;border-radius:4px;">
                                                <?php else: ?>
                                                    <div style="width:50px;height:50px;background:#eee;border-radius:4px;"></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($item->product_title) ?></td>
                                            <td><?= (int) $item->quantity ?></td>
                                            <td><?= number_format($item->price, 0, ',', '.') ?>₫</td>
                                            <td><strong><?= number_format($item->total, 0, ',', '.') ?>₫</strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="order-footer">
                            
                            <?php if (in_array($order->status, ['pending', 'failed'])): ?>
                                <?php if (in_array($order->paymentMethod->code ?? '', ['vnpay', 'bank_transfer'])): ?>
                                    <a href="<?= current_url() . '&payment_method_id=' . $order->payment_method_id . '&order_id=' . $order->id ?>" 
                                    class="btn btn-sm btn-primary mt-2">
                                        🔁 Thanh toán lại
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <a href="?page=my-orders&view=<?= $order->id ?>" class="btn btn-sm btn-outline mt-2">
                                Xem chi tiết
                            </a>       
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

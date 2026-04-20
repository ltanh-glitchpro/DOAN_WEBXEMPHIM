<?php
require_once __DIR__ . '/../../../db.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT * FROM phim WHERE id = ?");
$stmt->execute([$id]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movie) {
    echo "<div style='padding: 50px; text-align: center; color: #64748b;'><h3>Phim không tồn tại hoặc đã bị xóa!</h3><button onclick='loadContent(\"movies\")' style='margin-top:20px; padding:10px 20px; background:#3498db; color:white; border:none; border-radius:8px; cursor:pointer;'>Quay lại danh sách</button></div>";
    exit();
}

$stmtSelected = $conn->prepare("SELECT theloai_id FROM phim_theloai WHERE phim_id = ?");
$stmtSelected->execute([$id]);
$selectedGenres = $stmtSelected->fetchAll(PDO::FETCH_COLUMN);

$genres = $conn->query("SELECT * FROM theloai ORDER BY theloai_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div style="max-width: 1000px; margin: 20px auto; background: #ffffff; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0;">
    <div style="background: #f8fafc; padding: 20px 30px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;">
        <div style="display: flex; align-items: center;">
            <button onclick="loadContent('movies')" style="background: #ffffff; border: 1px solid #e2e8f0; width: 40px; height: 40px; border-radius: 10px; color: #64748b; cursor: pointer; margin-right: 15px; transition: all 0.3s;">
                <i class="fas fa-arrow-left"></i>
            </button>
            <h3 style="color: #1e293b; margin: 0; font-size: 1.25rem; font-weight: 700; letter-spacing: -0.025em;">CHỈNH SỬA PHIM</h3>
        </div>
        <div style="text-align: right;">
            <span style="font-size: 0.8rem; color: #94a3b8; display: block;">ID Phim: #<?= $movie['id'] ?></span>
            <span style="font-size: 0.85rem; color: #3498db; font-weight: 600;"><?= htmlspecialchars($movie['ten_phim']) ?></span>
        </div>
    </div>

    <form onsubmit="return handleEditMovie(event)" enctype="multipart/form-data" data-movie-id="<?= (int) $movie['id'] ?>" style="padding: 30px;">
        <input type="hidden" name="id" id="edit-movie-id" value="<?= (int) $movie['id'] ?>">

        <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 40px;">
            <div>
                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Tên phim (Tiếng Việt) <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="ten_phim" class="form-control" required style="width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; outline: none;" value="<?= htmlspecialchars($movie['ten_phim']) ?>">
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Tên khác (Anh/Trung)</label>
                    <input type="text" name="ten_khac" class="form-control" style="width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px;" value="<?= htmlspecialchars($movie['ten_khac'] ?? '') ?>">
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Ảnh bìa (URL)</label>
                    <input type="text" name="anh_bia" class="form-control" style="width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px;" value="<?= htmlspecialchars($movie['anh_bia']) ?>">
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Link trailer (tùy chọn)</label>
                    <input type="text" name="link_phim" class="form-control" style="width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px;" value="<?= htmlspecialchars($movie['link_phim']) ?>">
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Video phim mới (MP4)</label>
                    <input type="file" name="video_file" accept=".mp4,video/mp4" class="form-control" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff;">
                    <div style="margin-top: 8px; font-size: 0.8rem; color: #64748b;">Để trống nếu muốn giữ nguyên video hiện tại. Chỉ nhận file MP4, tối đa 500MB.</div>
                    <?php if (!empty($movie['video_path'])): ?>
                        <div style="margin-top: 10px; padding: 10px 12px; border-radius: 8px; background: #eff6ff; color: #1d4ed8; font-size: 0.85rem; border: 1px solid #bfdbfe;">
                            Video hiện tại: <?= htmlspecialchars($movie['video_path']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="background: #f8fafc; padding: 25px; border-radius: 12px; border: 1px solid #f1f5f9;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.85rem;">Trạng thái</label>
                        <select name="trang_thai" class="form-control" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: white;">
                            <option value="0" <?= $movie['trang_thai'] == 0 ? 'selected' : '' ?>>Đang chiếu</option>
                            <option value="1" <?= $movie['trang_thai'] == 1 ? 'selected' : '' ?>>Hoàn thành</option>
                            <option value="2" <?= $movie['trang_thai'] == 2 ? 'selected' : '' ?>>Sắp chiếu</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.85rem;">Năm</label>
                        <input type="number" name="nam_phat_hanh" class="form-control" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;" value="<?= $movie['nam_phat_hanh'] ?>">
                    </div>
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; font-weight: 600; color: #f59e0b; margin-bottom: 8px; font-size: 0.85rem;">
                        <i class="fas fa-star"></i> Điểm đánh giá (0 - 10)
                    </label>
                    <input type="number" name="danh_gia" class="form-control" step="0.1" min="0" max="10" style="width: 100%; padding: 10px; border: 1px solid #fcd34d; border-radius: 8px; background: #fffbeb;" value="<?= isset($movie['danh_gia']) ? $movie['danh_gia'] : '0.0' ?>">
                </div>

                <div style="margin-bottom: 0;">
                    <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.85rem;">Thể loại</label>
                    <div style="height: 165px; overflow-y: auto; border: 1px solid #cbd5e1; padding: 12px; border-radius: 10px; background: #ffffff; scrollbar-width: thin;">
                        <?php foreach ($genres as $g): ?>
                            <label style="display: flex; align-items: center; margin-bottom: 10px; cursor: pointer; font-size: 0.9rem; color: #334155;">
                                <input type="checkbox" name="theloai_ids[]" value="<?= $g['id'] ?>" style="width: 16px; height: 16px; margin-right: 10px; accent-color: #3498db;" <?= in_array($g['id'], $selectedGenres) ? 'checked' : '' ?>>
                                <?= htmlspecialchars($g['theloai_name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top: 30px;">
            <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Mô tả nội dung</label>
            <textarea name="mo_ta" class="form-control" rows="5" style="width: 100%; padding: 15px; border: 1px solid #cbd5e1; border-radius: 8px; resize: vertical; outline: none;"><?= htmlspecialchars($movie['mo_ta']) ?></textarea>
        </div>

        <div style="margin-top: 40px; padding-top: 25px; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 15px;">
            <button type="button" onclick="loadContent('movies')" style="padding: 12px 25px; background: #f1f5f9; color: #64748b; border: none; border-radius: 10px; cursor: pointer; font-weight: 600;">QUAY LẠI</button>
            <button type="submit" style="padding: 12px 40px; background: #f39c12; color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 700; box-shadow: 0 4px 14px rgba(243, 156, 18, 0.3);">
                <i class="fas fa-edit" style="margin-right: 8px;"></i> CẬP NHẬT PHIM
            </button>
        </div>
    </form>
</div>

<style>
    .form-control:focus {
        border-color: #3498db !important;
        box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
    }

    input::placeholder {
        color: #cbd5e1;
    }
</style>

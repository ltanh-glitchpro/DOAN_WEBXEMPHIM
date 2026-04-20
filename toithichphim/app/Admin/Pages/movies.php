<?php
require_once __DIR__ . '/../../../db.php';

// Truy vấn lấy danh sách phim kèm tên các thể loại
$sql = "SELECT p.*, GROUP_CONCAT(t.theloai_name SEPARATOR ', ') as cac_the_loai
        FROM phim p
        LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
        LEFT JOIN theloai t ON pt.theloai_id = t.id
        GROUP BY p.id
        ORDER BY p.id DESC";

$movies = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; gap: 20px;">
    <h3 style="color: #2c3e50; margin: 0; font-size: 1.4rem; white-space: nowrap;">
        <i class="fas fa-film" style="color: #3498db; margin-right: 10px;"></i> DANH SÁCH PHIM
    </h3>

    <div style="position: relative; flex-grow: 1; max-width: 400px;">
        <i class="fas fa-search" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
        <input type="text" id="movieSearchInput" 
       placeholder="Tìm tên phim, tên tiếng Anh..."  
       onkeyup="filterMovies()"
       spellcheck="false"
       style="width: 100%; padding: 11px 15px 11px 45px; border: 1px solid #edf2f7; border-radius: 10px; outline: none; background: #f8fafc; transition: 0.3s; font-family: 'Inter', sans-serif; font-size: 0.9rem;"
       onfocus="this.style.borderColor='#3498db'; this.style.background='white'; this.style.boxShadow='0 0 0 3px rgba(52, 152, 219, 0.1)';"
       onblur="this.style.borderColor='#edf2f7'; this.style.background='#f8fafc'; this.style.boxShadow='none';">
    </div>

    <button onclick="loadContent('add_movie')" style="padding: 10px 22px; background: #2ecc71; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; display: flex; align-items: center; gap: 8px; transition: 0.3s; box-shadow: 0 4px 10px rgba(46, 204, 113, 0.2); white-space: nowrap;">
        <i class="fas fa-plus-circle"></i> THÊM PHIM MỚI
    </button>
</div>

<div style="background: white; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #edf2f7;">
    <table id="movieTable" style="width: 100%; border-collapse: collapse; background: white;">
        <thead>
            <tr style="background: #f8fafc; border-bottom: 2px solid #edf2f7;">
                <th style="padding: 18px 15px; text-align: center; width: 60px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">STT</th>
                <th style="padding: 15px; text-align: left; width: 80px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Ảnh</th>
                <th style="padding: 15px; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Thông tin Phim</th>
                <th style="padding: 15px; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Thể loại</th>
                <th style="padding: 15px; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Trạng thái</th>
                <th style="padding: 15px; text-align: right; width: 120px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($movies as $key => $m): ?> 
            <tr style="border-bottom: 1px solid #f1f5f9; transition: 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                
                <td style="padding: 15px; text-align: center; color: #94a3b8; font-weight: 500; font-size: 0.9rem;">
                    <?= $key + 1 ?>
                </td>

                <td style="padding: 15px;">
                    <img src="<?= htmlspecialchars($m['anh_bia']) ?>" 
                         onerror="this.src='https://via.placeholder.com/60x85?text=No+Image'" 
                         style="width: 60px; height: 85px; object-fit: cover; border-radius: 8px; box-shadow: 0 3px 6px rgba(0,0,0,0.1); border: 1px solid #e2e8f0;">
                </td>

                <td style="padding: 15px;">
                    <div style="font-weight: 700; font-size: 1rem; color: #1e293b; margin-bottom: 5px;"><?= htmlspecialchars($m['ten_phim']) ?></div>
                    
                    <?php if(!empty($m['ten_khac'])): ?>
                    <div style="color: #e67e22; font-size: 0.85rem; font-style: italic; margin-bottom: 5px;">
                        <i class="fas fa-language"></i> <?= htmlspecialchars($m['ten_khac']) ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="font-size: 0.8rem; color: #64748b; display: flex; gap: 15px;">
                        <span><i class="far fa-calendar-alt"></i> <?= $m['nam_phat_hanh'] ?></span>
                        <span><i class="far fa-eye"></i> <?= number_format($m['luot_xem']) ?> lượt xem</span>
                    </div>
                </td>

                <td style="padding: 15px;">
                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                        <span style="background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; border: 1px solid #e2e8f0; font-weight: 500;">
                            <?= htmlspecialchars($m['cac_the_loai'] ?? 'Chưa rõ') ?>
                        </span>
                    </div>
                </td>

                <td style="padding: 15px;">
                    <?php if($m['trang_thai'] == 0): ?>
                        <span style="color: #3b82f6; background: #eff6ff; padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; border: 1px solid #dbeafe;">● ĐANG CHIẾU</span>
                    <?php elseif($m['trang_thai'] == 1): ?>
                        <span style="color: #10b981; background: #ecfdf5; padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; border: 1px solid #d1fae5;">● HOÀN THÀNH</span>
                    <?php else: ?>
                        <span style="color: #f59e0b; background: #fffbeb; padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; border: 1px solid #fef3c7;">● SẮP CHIẾU</span>
                    <?php endif; ?>
                </td>

                <td style="padding: 15px; text-align: right;">
                    <div style="display: flex; justify-content: flex-end; gap: 10px;">
                        <button onclick="loadContent('edit_movie', null, <?= $m['id'] ?>)" 
                                style="background: #f1f5f9; border: none; color: #3b82f6; cursor: pointer; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; transition: 0.3s;" 
                                title="Chỉnh sửa" onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='#f1f5f9'">
                            <i class="fas fa-edit"></i>
                        </button>
                        
                        <button onclick="deleteMovie(<?= $m['id'] ?>)" 
                                style="background: #fef2f2; border: none; color: #ef4444; cursor: pointer; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; transition: 0.3s;" 
                                title="Xóa phim" onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<script>
function filterMovies() {
    // Lấy giá trị từ ô input
    const input = document.getElementById("movieSearchInput");
    const filter = input.value.toLowerCase().trim();
    const table = document.getElementById("movieTable");
    const tr = table.getElementsByTagName("tr");
    let countVisible = 0;

    // Lặp qua tất cả các hàng trong bảng (bỏ qua hàng tiêu đề i=0)
    for (let i = 1; i < tr.length; i++) {
        const row = tr[i];
        // Lấy cột chứa Thông tin Phim (Cột thứ 3 - Index 2)
        const tdInfo = row.getElementsByTagName("td")[2];
        
        if (tdInfo) {
            const textValue = tdInfo.textContent || tdInfo.innerText;
            
            // Kiểm tra xem từ khóa có tồn tại trong text không
            if (textValue.toLowerCase().indexOf(filter) > -1) {
                row.style.display = ""; // Hiển thị
                countVisible++;
            } else {
                row.style.display = "none"; // Ẩn
            }
        }
    }

    // Tùy chọn: Hiển thị thông báo nếu không tìm thấy phim nào
    updateNoResultRow(countVisible, table);
}

// Hàm hỗ trợ hiển thị dòng "Không tìm thấy kết quả"
function updateNoResultRow(count, table) {
    let noResultRow = document.getElementById("no-result-row");
    
    if (count === 0) {
        if (!noResultRow) {
            const tbody = table.getElementsByTagName("tbody")[0];
            noResultRow = document.createElement("tr");
            noResultRow.id = "no-result-row";
            noResultRow.innerHTML = `
                <td colspan="6" style="padding: 40px; text-align: center; color: #94a3b8;">
                    <i class="fas fa-search-minus" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                    Không tìm thấy phim nào khớp với từ khóa của bạn.
                </td>
            `;
            tbody.appendChild(noResultRow);
        }
    } else {
        if (noResultRow) {
            noResultRow.remove();
        }
    }
}
</script>

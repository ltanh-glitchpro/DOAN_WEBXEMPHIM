<?php
require_once '../../db.php';

// Lấy danh sách thể loại
try {
    $stmt = $conn->query("SELECT * FROM theloai ORDER BY id DESC");
    $genres = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $genres = [];
}
?>

<div class="header-action" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
    <h3 style="color: #2c3e50;"><i class="fas fa-list"></i> Quản lý Thể loại</h3>
    <button onclick="openModal()" class="btn-add">
        <i class="fas fa-plus"></i> Thêm Thể loại
    </button>
</div>

<div class="table-container">
    <table id="genreTable">
        <thead>
            <tr>
                <th width="10%">ID</th>
                <th width="60%">Tên Thể loại</th>
                <th width="30%">Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($genres as $g): ?>
            <tr>
                <td>#<?= $g['id'] ?></td>
                <td style="font-weight: bold; color: #2c3e50; font-size: 15px;">
                    <?= htmlspecialchars($g['theloai_name']) ?>
                </td>
                <td>
                    <button onclick="openModal(<?= $g['id'] ?>, '<?= htmlspecialchars($g['theloai_name']) ?>')" 
                            class="action-btn btn-edit" title="Sửa">
                        <i class="fas fa-edit"></i> Sửa
                    </button>

                    <button onclick="deleteGenre(<?= $g['id'] ?>)" 
                            class="action-btn btn-delete" title="Xóa">
                        <i class="fas fa-trash"></i> Xóa
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php if(empty($genres)): ?>
                <tr><td colspan="3" style="text-align:center; padding: 20px;">Chưa có thể loại nào.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="genreModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;">
    <div style="background:white; padding:25px; border-radius:8px; width:400px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
        <h3 id="modalTitle" style="margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">Thêm Thể loại</h3>
        
        <form onsubmit="return handleGenreSubmit(event)">
            <input type="hidden" name="id" id="genreId"> <div class="form-group">
                <label>Tên Thể loại:</label>
                <input type="text" name="theloai_name" id="genreName" class="form-control" required placeholder="Nhập tên thể loại (VD: Tiên Hiệp)">
            </div>

            <div style="text-align:right; margin-top:20px;">
                <button type="button" onclick="closeModal()" style="padding:8px 15px; background:#95a5a6; color:white; border:none; border-radius:4px; cursor:pointer; margin-right:5px;">Hủy</button>
                <button type="submit" style="padding:8px 15px; background:#3498db; color:white; border:none; border-radius:4px; cursor:pointer;">Lưu lại</button>
            </div>
        </form>
    </div>
</div>

<script>
// 1. Hàm Mở Modal (Dùng chung cho cả Thêm và Sửa)
function openModal(id = null, name = '') {
    const modal = document.getElementById('genreModal');
    const title = document.getElementById('modalTitle');
    const inpId = document.getElementById('genreId');
    const inpName = document.getElementById('genreName');

    modal.style.display = 'flex'; // Hiện modal

    if (id) {
        // Chế độ Sửa
        title.innerText = 'Cập nhật Thể loại';
        inpId.value = id;
        inpName.value = name;
    } else {
        // Chế độ Thêm mới
        title.innerText = 'Thêm Thể loại mới';
        inpId.value = '';
        inpName.value = '';
    }
    inpName.focus();
}

// 2. Hàm Đóng Modal
function closeModal() {
    document.getElementById('genreModal').style.display = 'none';
}

// 3. Hàm Xử lý Submit Form (Gọi AJAX)
function handleGenreSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    
    // Xác định hành động dựa trên việc có ID hay không
    const action = formData.get('id') ? 'edit' : 'add';
    formData.append('action', action);

    fetch('application/genre_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === 'success') {
            alert(res.message);
            closeModal();
            loadContent('genres'); // Tải lại trang danh sách
        } else {
            alert('Lỗi: ' + res.message);
        }
    })
    .catch(err => alert('Lỗi kết nối server'));
    
    return false;
}

// 4. Hàm Xóa Thể loại
function deleteGenre(id) {
    if(confirm('CẢNH BÁO: Bạn có chắc chắn muốn xóa? Các phim thuộc thể loại này sẽ bị mất liên kết thể loại.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        fetch('application/genre_actions.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            if(res.status === 'success') {
                alert(res.message);
                loadContent('genres');
            } else {
                alert('Lỗi: ' + res.message);
            }
        })
        .catch(err => alert('Lỗi kết nối server'));
    }
}
</script>
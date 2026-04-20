<?php
require_once __DIR__ . '/../../../db.php';

// Lấy danh sách thể loại
$stmt = $conn->query("SELECT * FROM theloai ORDER BY id DESC");
$genres = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; gap: 20px;">
    <h3 style="color: #2c3e50; margin: 0; font-size: 1.4rem; white-space: nowrap;">
        <i class="fas fa-list" style="color: #3498db; margin-right: 10px;"></i> QUẢN LÝ THỂ LOẠI
    </h3>

    <div style="position: relative; flex-grow: 1; max-width: 400px;">
        <i class="fas fa-search" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
        <input type="text" id="genreSearchInput" 
       placeholder="Tìm tên thể loại..."  
       onkeyup="filterGenres()"
       spellcheck="false"
       style="width: 100%; padding: 11px 15px 11px 45px; border: 1px solid #edf2f7; border-radius: 10px; outline: none; background: #f8fafc; transition: 0.3s; font-family: 'Inter', sans-serif; font-size: 0.9rem;"
       onfocus="this.style.borderColor='#3498db'; this.style.background='white'; this.style.boxShadow='0 0 0 3px rgba(52, 152, 219, 0.1)';"
       onblur="this.style.borderColor='#edf2f7'; this.style.background='#f8fafc'; this.style.boxShadow='none';">
    </div>

    <button onclick="openModal()" style="padding: 10px 22px; background: #2ecc71; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; display: flex; align-items: center; gap: 8px; transition: 0.3s; box-shadow: 0 4px 10px rgba(46, 204, 113, 0.2); white-space: nowrap;">
        <i class="fas fa-plus-circle"></i> THÊM THỂ LOẠI
    </button>
</div>

<div style="background: white; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #edf2f7;">
    <table id="genreTable" style="width: 100%; border-collapse: collapse; background: white;">
        <thead>
            <tr style="background: #f8fafc; border-bottom: 2px solid #edf2f7;">
                <th style="padding: 18px 15px; text-align: center; width: 60px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">ID</th>
                <th style="padding: 15px; text-align: left; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Tên Thể loại</th>
                <th style="padding: 15px; text-align: right; width: 120px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($genres as $key => $g): ?>
            <tr style="border-bottom: 1px solid #f1f5f9; transition: 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                
                <td style="padding: 15px; text-align: center; color: #94a3b8; font-weight: 500; font-size: 0.9rem;">
                    #<?= $g['id'] ?>
                </td>

                <td style="padding: 15px;">
                    <div style="font-weight: 700; font-size: 1rem; color: #1e293b;"><?= htmlspecialchars($g['theloai_name']) ?></div>
                </td>

                <td style="padding: 15px; text-align: right;">
                    <div style="display: flex; justify-content: flex-end; gap: 10px;">
                        <button onclick="openModal(<?= $g['id'] ?>, '<?= htmlspecialchars($g['theloai_name']) ?>')" 
                                style="background: #f1f5f9; border: none; color: #3b82f6; cursor: pointer; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; transition: 0.3s;" 
                                title="Chỉnh sửa" onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='#f1f5f9'">
                            <i class="fas fa-edit"></i>
                        </button>
                        
                        <button onclick="deleteGenre(<?= $g['id'] ?>)" 
                                style="background: #fef2f2; border: none; color: #ef4444; cursor: pointer; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; transition: 0.3s;" 
                                title="Xóa thể loại" onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php if(empty($genres)): ?>
                <tr>
                    <td colspan="3" style="padding: 40px; text-align: center; color: #94a3b8;">
                        <i class="fas fa-box-open" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                        Chưa có thể loại nào.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="genreModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;">
    <div style="background:white; padding:25px; border-radius:12px; width:400px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <h3 id="modalTitle" style="margin-top:0; margin-bottom:20px; border-bottom:1px solid #edf2f7; padding-bottom:15px; color: #2c3e50; font-size: 1.2rem;">Thêm Thể loại</h3>
        
        <form onsubmit="return handleGenreSubmit(event)">
            <input type="hidden" name="id" id="genreId"> 
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 0.9rem;">Tên Thể loại <span style="color: #ef4444;">*</span></label>
                <input type="text" name="theloai_name" id="genreName" required placeholder="Ví dụ: Tiên Hiệp, Hành Động..."
                       style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; transition: 0.3s; box-sizing: border-box;"
                       onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)';"
                       onblur="this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';">
            </div>

            <div style="text-align:right; margin-top:25px; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeModal()" 
                        style="padding: 10px 18px; background: #f1f5f9; color: #475569; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: 0.2s;"
                        onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                    Hủy
                </button>
                <button type="submit" 
                        style="padding: 10px 24px; background: #3b82f6; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: 0.2s; box-shadow: 0 4px 6px rgba(59, 130, 246, 0.2);"
                        onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                    Lưu Lại
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id = null, name = '') {
    const modal = document.getElementById('genreModal');
    const title = document.getElementById('modalTitle');
    const inpId = document.getElementById('genreId');
    const inpName = document.getElementById('genreName');

    modal.style.display = 'flex'; // Hiện modal

    if (id) {
        title.innerText = 'Cập nhật Thể loại';
        inpId.value = id;
        inpName.value = name;
    } else {
        title.innerText = 'Thêm Thể loại mới';
        inpId.value = '';
        inpName.value = '';
    }
    setTimeout(() => inpName.focus(), 100);
}

function closeModal() {
    document.getElementById('genreModal').style.display = 'none';
}

function handleGenreSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    
    // Add action param correctly
    const action = formData.get('id') ? 'edit' : 'add';
    formData.append('action', action);
    
    const btnSubmit = form.querySelector('button[type="submit"]');
    const originalText = btnSubmit.innerText;
    btnSubmit.innerText = 'Đang lưu...';
    btnSubmit.disabled = true;

    fetch('api/api_genres.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === 'success') {
            alert(res.message);
            closeModal();
            loadContent('genres'); 
        } else {
            alert('Lỗi: ' + res.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Lỗi kết nối server');
    })
    .finally(() => {
        btnSubmit.innerText = originalText;
        btnSubmit.disabled = false;
    });
    
    return false;
}

function deleteGenre(id) {
    if(confirm('CẢNH BÁO: Phim đang thuộc thể loại này sẽ bị mất liên kết thể loại. Bạn chắc chắn muốn xóa?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        fetch('api/api_genres.php', {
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

function filterGenres() {
    const input = document.getElementById("genreSearchInput");
    const filter = input.value.toLowerCase().trim();
    const table = document.getElementById("genreTable");
    const tr = table.getElementsByTagName("tr");
    let countVisible = 0;

    for (let i = 1; i < tr.length; i++) {
        const row = tr[i];
        if (row.id === "no-result-row") continue;
        
        const tdName = row.getElementsByTagName("td")[1];
        
        if (tdName) {
            const textValue = tdName.textContent || tdName.innerText;
            if (textValue.toLowerCase().indexOf(filter) > -1) {
                row.style.display = ""; 
                countVisible++;
            } else {
                row.style.display = "none"; 
            }
        }
    }

    updateNoResultRowGenre(countVisible, table);
}

function updateNoResultRowGenre(count, table) {
    let noResultRow = document.getElementById("no-result-row");
    
    if (count === 0) {
        if (!noResultRow) {
            const tbody = table.getElementsByTagName("tbody")[0];
            noResultRow = document.createElement("tr");
            noResultRow.id = "no-result-row";
            noResultRow.innerHTML = `
                <td colspan="3" style="padding: 40px; text-align: center; color: #94a3b8;">
                    <i class="fas fa-search-minus" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                    Không tìm thấy thể loại nào khớp với từ khóa.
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

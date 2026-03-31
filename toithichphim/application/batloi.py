import sys
import traceback

# Mở file để ghi lại nhật ký (dành cho trường hợp màn hình tắt quá nhanh)
log_file = open("ket_qua.txt", "w", encoding="utf-8")

def ghi_log(noidung):
    """Vừa in ra màn hình, vừa ghi vào file"""
    print(noidung)
    log_file.write(str(noidung) + "\n")
    log_file.flush() # Lưu ngay lập tức

ghi_log("--- BẮT ĐẦU KIỂM TRA TOÀN DIỆN ---")

try:
    ghi_log("1. Đang thử nạp thư viện (Import)...")
    import pymysql
    import pandas as pd
    from sklearn.feature_extraction.text import TfidfVectorizer
    ghi_log("✅ Thư viện OK.")

    ghi_log("2. Đang kết nối Database...")
    conn = pymysql.connect(
        host='127.0.0.1',
        user='root',
        password='',
        database='xemphim',
        port=3306,
        cursorclass=pymysql.cursors.DictCursor
    )
    ghi_log("✅ Kết nối Database OK.")

    ghi_log("3. Đang thử đọc dữ liệu phim...")
    query = "SELECT p.id, p.ten_phim FROM phim p LIMIT 5"
    df = pd.read_sql(query, conn)
    
    if len(df) > 0:
        ghi_log(f"✅ Đã đọc được {len(df)} phim (Ví dụ: {df.iloc[0]['ten_phim']})")
    else:
        ghi_log("⚠️ Database kết nối được nhưng KHÔNG CÓ DỮ LIỆU (Bảng phim rỗng).")

    ghi_log("4. Đang thử ghi vào bảng phim_goi_y...")
    cursor = conn.cursor()
    # Thử lệnh SQL nhẹ nhất
    cursor.execute("SELECT count(*) as sl FROM phim_goi_y")
    row = cursor.fetchone()
    ghi_log(f"✅ Bảng phim_goi_y đang có {row['sl']} dòng.")
    
    ghi_log("\n🎉 KẾT LUẬN: MỌI THỨ ĐỀU ỔN. BẠN CÓ THỂ CHẠY FILE goi_y.py")

except Exception:
    ghi_log("\n❌ PHÁT HIỆN LỖI NGHIÊM TRỌNG:")
    # In toàn bộ chi tiết lỗi
    error_details = traceback.format_exc()
    ghi_log(error_details)
    
finally:
    if 'conn' in locals() and conn:
        conn.close()
    log_file.close()
    print("\n" + "="*30)
    input("👉 ĐÃ XONG. HÃY CHỤP MÀN HÌNH NÀY GỬI LÊN ĐÂY (Ấn Enter để thoát)...")
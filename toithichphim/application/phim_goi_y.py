import pymysql
import pandas as pd
import re
import sys
import io
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.preprocessing import MinMaxScaler
import warnings

# --- KHẮC PHỤC LỖI TIẾNG VIỆT TRÊN WINDOWS ---
if sys.version_info >= (3, 7):
    sys.stdout.reconfigure(encoding='utf-8')
else:
    sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')

warnings.filterwarnings('ignore')

db_config = {
    'user': 'root', 'password': '', 'host': 'localhost', 'database': 'xemphim', 'port': 3306
}

def nlp_clean(text):
    if not text or text == 'nan': return ""
    text = str(text).lower()
    text = re.sub(r'[^\w\s]', ' ', text)
    return " ".join(text.split())

def main():
    try:
        print(" > [1/5] Đang kết nối cơ sở dữ liệu...")
        conn = pymysql.connect(**db_config)
        
        query = """
            SELECT p.id, p.ten_phim, p.mo_ta, p.danh_gia, p.luot_xem, 
            (SELECT GROUP_CONCAT(tl.theloai_name SEPARATOR ' ') 
             FROM theloai tl 
             JOIN phim_theloai ptl ON tl.id = ptl.theloai_id 
             WHERE ptl.phim_id = p.id) as theloai
            FROM phim p
        """
        df = pd.read_sql(query, conn)
        
        if len(df) == 0:
            print(" ! Cảnh báo: Không có dữ liệu phim.")
            return

        print(f" > [2/5] Đang phân tích nội dung cho {len(df)} phim...")
        df['content'] = (
            df['ten_phim'].astype(str) + " " + 
            (df['theloai'].astype(str) + " ") * 2 + 
            df['mo_ta'].astype(str)
        ).apply(nlp_clean)

        print(" > [3/5] Tính toán tương đồng nội dung (TF-IDF)...")
        tfidf = TfidfVectorizer(stop_words=['và', 'của', 'là', 'phim'])
        tfidf_matrix = tfidf.fit_transform(df['content'])
        cosine_sim = cosine_similarity(tfidf_matrix, tfidf_matrix)

        print(" > [4/5] Chuẩn hóa đánh giá và lượt xem...")
        scaler = MinMaxScaler()
        df['danh_gia'] = df['danh_gia'].fillna(0)
        df['luot_xem'] = df['luot_xem'].fillna(0)
        df[['rating_norm', 'view_norm']] = scaler.fit_transform(df[['danh_gia', 'luot_xem']])

        print(" > [5/5] Cập nhật Database gợi ý...")
        cursor = conn.cursor()
        cursor.execute("SET FOREIGN_KEY_CHECKS=0")
        cursor.execute("TRUNCATE TABLE phim_goi_y")
        
        values = []
        W_SIM, W_RATING, W_VIEW = 0.7, 0.2, 0.1

        for idx, row in df.iterrows():
            current_id = int(row['id'])
            final_scores = (cosine_sim[idx] * W_SIM) + (df['rating_norm'] * W_RATING) + (df['view_norm'] * W_VIEW)
            
            sim_scores = sorted(list(enumerate(final_scores)), key=lambda x: x[1], reverse=True)
            
            count = 0
            for i, score in sim_scores:
                similar_id = int(df.loc[i, 'id'])
                if current_id == similar_id: continue
                
                values.append((current_id, similar_id, float(score)))
                count += 1
                if count >= 10: break

        sql = "INSERT INTO phim_goi_y (movie_id, similar_movie_id, score) VALUES (%s, %s, %s)"
        cursor.executemany(sql, values)
        conn.commit()
        
        print("SUCCESS: Hệ thống đã cập nhật xong toàn bộ gợi ý Hybrid.")

    except Exception as e:
        print(f"ERROR: {str(e)}")
    finally:
        if 'conn' in locals(): conn.close()

if __name__ == "__main__":
    main()
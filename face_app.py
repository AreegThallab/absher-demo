# -*- coding: utf-8 -*-
import os
import time
import json
import csv
import cv2
import numpy as np
import requests
import gradio as gr

# مسار مجلد المشروع (نفس مجلد هذا الملف)
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# ملف CSV اللي فيه الروابط أو المسارات المحلية للصور
CSV_FILE = os.path.join(BASE_DIR, "database.csv")

# مجلد كاش نحفظ فيه الصور بدل ما نحملها كل مرة (اختياري لكنه مفيد)
FACE_CACHE_DIR = os.path.join(BASE_DIR, "face_cache")
os.makedirs(FACE_CACHE_DIR, exist_ok=True)

# ملف النتيجة اللي راح تقرأه PHP
RESULT_FILE = os.path.join(BASE_DIR, "face_result.json")

# ملف الهدف (رقم الهوية اللي نتحقق منه حالياً)
TARGET_FILE = os.path.join(BASE_DIR, "auth_target.json")

print("📁 BASE_DIR        =", BASE_DIR)
print("📁 CSV_FILE        =", CSV_FILE)
print("📁 FACE_CACHE_DIR  =", FACE_CACHE_DIR)
print("📁 RESULT_FILE     =", RESULT_FILE)
print("📁 TARGET_FILE     =", TARGET_FILE)

# تحميل نموذج كشف الوجوه
face_detector = cv2.CascadeClassifier(
    cv2.data.haarcascades + "haarcascade_frontalface_default.xml"
)

# Dictionary لحفظ بصمة الوجه لكل مستخدم: user_id -> صورة وجه (numpy)
face_templates = {}

# 🔒 عتبة التطابق (0 إلى 1) – كل ما قربت من 1 كان التطابق أقوى
THRESHOLD = 0.85


def get_target_id():
    """قراءة رقم الهوية المستهدف من ملف auth_target.json"""
    try:
        with open(TARGET_FILE, "r", encoding="utf-8") as f:
            data = json.load(f)
        return str(data.get("id") or "").strip()
    except Exception:
        return ""


def cosine_similarity(a, b):
    """تشابه كوني بين صورتين (بعد فردهما إلى متجه واحد)"""
    a = np.asarray(a, dtype=float).ravel()
    b = np.asarray(b, dtype=float).ravel()
    na = np.linalg.norm(a)
    nb = np.linalg.norm(b)
    if na == 0 or nb == 0:
        return 0.0
    return float(np.dot(a, b) / (na * nb))


def download_image_to_cache(user_id, url):
    """
    يحمل الصورة إما من:
      - رابط إنترنت (http/https)
      - أو مسار ملف محلي داخل المشروع (مثل faces/1700000000.jpg)
    ثم يحفظها في الكاش، ويرجع الصورة كـ np.array.
    """
    cache_path = os.path.join(FACE_CACHE_DIR, f"{user_id}.jpg")

    # لو الصورة موجودة في الكاش نرجعها مباشرة
    if os.path.exists(cache_path):
        img = cv2.imread(cache_path)
        if img is not None:
            print(f"✅ قراءة صورة {user_id} من الكاش: {cache_path}")
            return img
        else:
            print(f"⚠️ فشل قراءة صورة {user_id} من الكاش، سنحاول إعادة التحميل.")

    is_web_url = url.startswith("http://") or url.startswith("https://")

    if is_web_url:
        # تحميل من الإنترنت
        try:
            print(f"⬇️ تحميل صورة الوجه للمستخدم {user_id} من الإنترنت: {url}")
            resp = requests.get(url, timeout=15)
            resp.raise_for_status()
        except Exception as e:
            print(f"❌ فشل تحميل الصورة من الإنترنت لـ {user_id}: {e}")
            return None

            img_array = np.frombuffer(resp.content, np.uint8)
            img = cv2.imdecode(img_array, cv2.IMREAD_COLOR)
    else:
        # قراءة من ملف محلي
        local_path = url
        if not os.path.isabs(local_path):
            local_path = os.path.join(BASE_DIR, local_path)

        print(f"📂 قراءة صورة الوجه للمستخدم {user_id} من ملف محلي: {local_path}")
        img = cv2.imread(local_path)

    if img is None:
        print(f"❌ تعذر قراءة الصورة لـ {user_id} من: {url}")
        return None

    cv2.imwrite(cache_path, img)
    print(f"💾 تم حفظ صورة {user_id} في الكاش: {cache_path}")
    return img


def _detect_biggest_face(gray_img):
    """
    ترجع أكبر وجه في الصورة (لو فيه أكثر من وجه)
    أو None لو ما فيه أي وجه.
    """
    faces = face_detector.detectMultiScale(gray_img, 1.1, 4)

    if len(faces) == 0:
        return None

    # نختار الوجه الأكبر مساحة
    biggest = max(faces, key=lambda box: box[2] * box[3])
    (x, y, w, h) = biggest

    # لو الوجه صغير جدًا، نعتبره غير صالح (بعيد كثير)
    if w < 80 or h < 80:
        return None

    return (x, y, w, h)


def load_faces_from_csv():
    """
    قراءة ملف CSV واستخراج بصمات الوجوه
    CSV يجب أن يحتوي على:
      - ID
      - Face_Link
    """
    if not os.path.exists(CSV_FILE):
        print("⚠️ ملف database.csv غير موجود، تأكدي من اسمه ومساره.")
        return

    print("📖 جاري قراءة ملف database.csv...")
    with open(CSV_FILE, newline="", encoding="utf-8") as f:
        reader = csv.DictReader(f)

        for row in reader:
            user_id = str(row.get("ID") or row.get("id") or "").strip()
            face_link = (row.get("Face_Link") or row.get("face_link") or "").strip()

            if not user_id or not face_link:
                continue

            if user_id in face_templates:
                continue

            img = download_image_to_cache(user_id, face_link)
            if img is None:
                continue

            img_gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
            img_gray = cv2.equalizeHist(img_gray)  # تحسين الإضاءة

            bbox = _detect_biggest_face(img_gray)
            if bbox is None:
                print(f"❌ لم يتم العثور على وجه واضح في صورة المستخدم: {user_id}")
                continue

            (x, y, w, h) = bbox
            face_templates[user_id] = img_gray[y:y + h, x:x + w]
            print(f"✔️ تم حفظ بصمة الوجه للمستخدم: {user_id}")


def analyze_and_save_result(verified, matched_id, score):
    """
    حفظ النتيجة في ملف JSON عشان PHP يقدر يقراها.
    """
    data = {
        "verified": bool(verified),
        "matched_id": matched_id,
        "score": float(score) if score is not None else None,
        "threshold": float(THRESHOLD),
        "timestamp": time.time(),
    }

    with open(RESULT_FILE, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)

    print("📝 تم حفظ نتيجة التحقق في:", RESULT_FILE, "=>", data)
    return verified


def verify_face_core(input_image_bgr):
    """
    التحقق 1:1 من صورة الوجه:
    - نقرأ رقم الهوية الهدف من auth_target.json
    - نستخدم بصمة الوجه المسجلة في CSV
    - نقيس التشابه الكوني بين الصورتين
    """
    gray = cv2.cvtColor(input_image_bgr, cv2.COLOR_BGR2GRAY)
    gray = cv2.equalizeHist(gray)  # تحسين الإضاءة

    bbox = _detect_biggest_face(gray)
    if bbox is None:
        analyze_and_save_result(False, None, None)
        return "❌ لم يتم العثور على وجه واضح في الصورة، حاولي تقرّبين الكاميرا."

    (x, y, w, h) = bbox
    input_face = gray[y:y + h, x:x + w]

    target_id = get_target_id()
    print("🎯 target_id من auth_target.json =", target_id)

    if not target_id:
        analyze_and_save_result(False, None, None)
        return "⚠️ لم يتم تحديد هوية الهدف للتحقق (auth_target.json مفقود أو فارغ)."

    stored_face = face_templates.get(target_id)
    if stored_face is None:
        analyze_and_save_result(False, None, None)
        return "⚠️ لا توجد صورة مسجلة لهذا المستخدم في النظام."

    # توحيد المقاس
    TARGET_SIZE = (128, 128)
    stored_face_resized = cv2.resize(stored_face, TARGET_SIZE)
    input_face_resized = cv2.resize(input_face, TARGET_SIZE)

    # نحسب التشابه (0 إلى 1)
    score = cosine_similarity(stored_face_resized, input_face_resized)
    verified = score >= THRESHOLD

    analyze_and_save_result(verified, target_id if verified else None, score)

    if verified:
        return (
            f"🎯 تم التحقق من الوجه بنجاح للمستخدم ({target_id}).\n"
            f"🔎 درجة التطابق: {score:.2f} (العتبة {THRESHOLD})"
        )
    else:
        return (
            "❌ الوجه غير مطابق لصاحب الحساب.\n"
            f"🔎 درجة التطابق: {score:.2f} (أقل من العتبة {THRESHOLD})"
        )


# تحميل بصمات الوجوه عند بدء التشغيل
load_faces_from_csv()


# ===== واجهة Gradio =====

def verify_face_ui(image_numpy):
    """
    Gradio يعطينا الصورة كـ Numpy Array (RGB).
    نحولها لـ BGR ونكمل التحقق.
    """
    if image_numpy is None:
        analyze_and_save_result(False, None, None)
        return "📷 التقطي صورة، ثم اضغطي زر التحقق."

    img_bgr = cv2.cvtColor(image_numpy, cv2.COLOR_RGB2BGR)
    return verify_face_core(img_bgr)


with gr.Blocks() as demo_face:
    gr.Markdown("## 👁 نظام حصين للتحقق من الوجه (1:1 من قاعدة البيانات)")
    gr.Markdown(
        "📷 التقطي صورة لوجهك، ثم اضغطي زر (تحقق من الوجه الآن) لمتابعة عملية التحقق."
    )

    img_input = gr.Image(
        sources=["webcam", "upload"],   # كاميرا + رفع كخطة احتياط
        type="numpy",                   # مصفوفة صورة
        label="📷 التقطي صورة من الكاميرا",
    )

    result = gr.Textbox(label="📌 النتيجة")

    btn = gr.Button("تحقق من الوجه الآن")
    btn.click(fn=verify_face_ui, inputs=img_input, outputs=result)

demo_face.launch(server_name="127.0.0.1", server_port=7860)

import os
import gradio as gr
from deepface import DeepFace
import json
import time

# مسار مجلد الملف نفسه (absher)
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
RESULT_FILE = os.path.join(BASE_DIR, "face_result.json")

def save_result(verified, distance=None, threshold=None):
    data = {
        "verified": bool(verified),
        "distance": float(distance) if distance is not None else None,
        "threshold": float(threshold) if threshold is not None else None,
        "timestamp": time.time()
    }
    with open(RESULT_FILE, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False)

def verify_faces(ref_img, live_img):
    # ref_img = مسار الصورة المرفوعة
    # live_img = مسار الصورة من الكاميرا
    if ref_img is None or live_img is None:
        msg = "الرجاء رفع صورة مرجعية ثم التقاط صورة من الكاميرا."
        save_result(False)  # نفشل التحقق
        return msg

    try:
        result = DeepFace.verify(
            img1_path=ref_img,
            img2_path=live_img,
            model_name="Facenet",
            detector_backend="opencv",  # كاشف بسيط
            enforce_detection=True
        )
    except Exception as e:
        msg = f"خطأ أثناء التعرف على الوجه: {e}"
        save_result(False)
        return msg

    verified = bool(result.get("verified", False))
    distance = result.get("distance", None)
    threshold = result.get("threshold", None)

    # نحفظ النتيجة في الملف
    save_result(verified, distance, threshold)

    msg = "✅ نفس الشخص\n" if verified else "❌ شخص مختلف\n"

    if distance is not None and threshold is not None:
        msg += f"المسافة = {distance:.3f} (الحد = {threshold:.3f})"

    return msg


with gr.Blocks() as demo:
    gr.Markdown("## التحقق من تطابق الوجه (صورة + كاميرا)")
    with gr.Row():
        ref = gr.Image(
            label="الصورة المرجعية (Upload)",
            type="filepath",
            sources=["upload"]
        )
        live = gr.Image(
            label="الصورة من الكاميرا (Webcam)",
            type="filepath",
            sources=["webcam"]
        )
    out = gr.Textbox(label="النتيجة")
    btn = gr.Button("تحقق")
    btn.click(verify_faces, [ref, live], out)

# نفس البورت اللي حاطة في صفحة PHP
demo.launch(server_name="127.0.0.1", server_port=7861)

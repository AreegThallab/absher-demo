# -*- coding: utf-8 -*-
import os
import time
import json
import shutil
import gradio as gr

# مجلد المشروع
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# مجلد تخزين البصمات الصوتية (wav لكل مستخدم)
VOICES_DIR = os.path.join(BASE_DIR, "voices")
os.makedirs(VOICES_DIR, exist_ok=True)

# ملف يحدد رقم الهوية / المستخدم الهدف
TARGET_FILE = os.path.join(BASE_DIR, "auth_target.json")

# ملف نتيجة التسجيل يقرأه PHP
ENROLL_RESULT_FILE = os.path.join(BASE_DIR, "voice_enroll_result.json")

print("📁 VOICES_DIR        =", VOICES_DIR)
print("📁 TARGET_FILE       =", TARGET_FILE)
print("📁 ENROLL_RESULT_FILE=", ENROLL_RESULT_FILE)


def get_target_id():
    """قراءة رقم الهوية المستهدف من auth_target.json"""
    try:
        with open(TARGET_FILE, "r", encoding="utf-8") as f:
            data = json.load(f)
        return str(data.get("id") or "").strip()
    except Exception:
        return ""


def save_enroll_result(ok, msg, path=None):
    """حفظ نتيجة التسجيل في JSON ليستعملها PHP"""
    data = {
        "success": bool(ok),
        "message": msg,
        "file_path": path,
        "timestamp": time.time(),
    }
    with open(ENROLL_RESULT_FILE, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)


def enroll_voice(audio_path):
    """تسجيل البصمة الصوتية لأول مرة"""
    if not audio_path:
        save_enroll_result(False, "لم يتم استلام أي تسجيل.", None)
        return "⚠️ سجّل صوتك أولاً من الميكروفون."

    target_id = get_target_id()
    if not target_id:
        save_enroll_result(False, "لم يتم تحديد رقم الهوية الهدف.", None)
        return "⚠️ لا يوجد رقم هوية مستهدف. تأكدي أن auth_target.json تم إنشاؤه من PHP."

    # نخزن الملف باسم رقم الهوية: voices/<id>.wav
    dest_path = os.path.join(VOICES_DIR, f"{target_id}.wav")
    try:
        shutil.copy(audio_path, dest_path)
    except Exception as e:
        save_enroll_result(False, f"فشل حفظ الملف: {e}", None)
        return f"❌ حدث خطأ أثناء حفظ بصمة الصوت: {e}"

    # نخزن النتيجة
    save_enroll_result(True, "تم حفظ بصمة الصوت بنجاح.", dest_path)
    print(f"✅ تم حفظ بصمة صوتية للمستخدم {target_id} في {dest_path}")

    return (
        f"✔️ تم حفظ بصمتك الصوتية بنجاح لهذا الحساب.\n"
        f"🆔 رقم الهوية: {target_id}\n"
        f"📁 المسار: {dest_path}"
    )


title = "🟢 تسجيل البصمة الصوتية لأول مرة"
description = (
    "سجّل جملة قصيرة بصوت واضح، وسيتم حفظ التسجيل كبصمة صوتية لهذا الحساب "
    "لاستخدامها لاحقًا في التحقق الأمني."
)

audio_input = gr.Audio(
    sources=["microphone"],
    type="filepath",
    label="🎤 اضغط للتسجيل من الميكروفون ثم أرسل"
)

result_box = gr.Textbox(label="📌 النتيجة", lines=3)

demo = gr.Interface(
    fn=enroll_voice,
    inputs=audio_input,
    outputs=result_box,
    title=title,
    description=description,
)

# بورت التسجيل 7863
demo.launch(server_name="127.0.0.1", server_port=7863)

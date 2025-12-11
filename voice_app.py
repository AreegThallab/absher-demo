# -*- coding: utf-8 -*-
import os
import time
import json
import csv
import requests
import numpy as np
import librosa
import gradio as gr

# --------------------------
# إعداد المسارات
# --------------------------
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# بصمات المستخدمين الجدد (اللي سجّلوا صوتهم عندكم)
VOICES_DIR = os.path.join(BASE_DIR, "voices")
os.makedirs(VOICES_DIR, exist_ok=True)

# ملف الأصوات القديم (المستخدمين القدامى) بصيغة CSV
CSV_FILE = os.path.join(BASE_DIR, "database.csv")

# كاش لتحميل الأصوات من الروابط الموجودة في CSV
VOICE_CACHE_DIR = os.path.join(BASE_DIR, "audio_cache")
os.makedirs(VOICE_CACHE_DIR, exist_ok=True)

# ملف الهدف: رقم الهوية الحالي اللي نتحقق منه
TARGET_FILE = os.path.join(BASE_DIR, "auth_target.json")

# ملف نتيجة التحقق يقرأه PHP
RESULT_FILE = os.path.join(BASE_DIR, "voice_result.json")

print("📁 VOICES_DIR   =", VOICES_DIR)
print("📁 CSV_FILE     =", CSV_FILE)
print("📁 TARGET_FILE  =", TARGET_FILE)
print("📁 RESULT_FILE  =", RESULT_FILE)

# --------------------------
# إعدادات المودل
# --------------------------
SR_TARGET = 16000          # معدل العينة
THRESHOLD = 0.75           # عتبة التطابق (عدّليها لو حبيتي)

# قاعدة البيانات للقدامى من CSV: user_id -> feature_vector
csv_voice_db = {}


# --------------------------
# دوال مساعدة
# --------------------------
def get_target_id():
    """قراءة رقم الهوية الهدف من auth_target.json"""
    try:
        with open(TARGET_FILE, "r", encoding="utf-8") as f:
            data = json.load(f)
        return str(data.get("id") or "").strip()
    except Exception:
        return ""


def download_audio_to_cache(user_id, url):
    """
    تحميل ملف صوت:
      - لو الرابط يبدأ بـ http/https → نحمّله إلى audio_cache/
      - لو مسار محلي (مثل voices/1121000000.wav) → نرجّع مسار الملف مباشرة من المشروع
    """
    # هل هو رابط ويب ولا مسار ملف؟
    is_web_url = url.startswith("http://") or url.startswith("https://")

    if is_web_url:
        # --------- حالة رابط إنترنت (زي بيانات CSV القديمة) ---------
        clean_url = url.split("?")[0]
        _, ext = os.path.splitext(clean_url)
        if not ext:
            ext = ".wav"

        cache_path = os.path.join(VOICE_CACHE_DIR, f"{user_id}{ext}")

        # لو سبق وحمّلناه من قبل، نستخدمه مباشرة
        if os.path.exists(cache_path):
            return cache_path

        try:
            print(f"⬇️ تحميل الصوت للمستخدم {user_id} من: {url}")
            resp = requests.get(url, timeout=20)
            resp.raise_for_status()
        except Exception as e:
            print(f"❌ فشل تحميل الصوت لـ {user_id}: {e}")
            return None

        with open(cache_path, "wb") as f:
            f.write(resp.content)

        return cache_path

    else:
        # --------- حالة مسار محلي داخل المشروع ---------
        # مثال: voices/1121000000.wav
        local_path = url
        if not os.path.isabs(local_path):
            local_path = os.path.join(BASE_DIR, local_path)

        print(f"📂 استخدام ملف صوت محلي للمستخدم {user_id}: {local_path}")

        if os.path.exists(local_path):
            return local_path
        else:
            print(f"❌ لم يتم العثور على الملف الصوتي المحلي: {local_path}")
            return None


def extract_voice_features(path):
    """استخراج MFCC (13 قيمة متوسطة) من ملف صوتي"""
    try:
        y, sr = librosa.load(path, sr=SR_TARGET)
        if y is None or len(y) == 0:
            print(f"⚠️ ملف صوتي فارغ أو غير صالح: {path}")
            return None
        mfcc = librosa.feature.mfcc(y=y, sr=SR_TARGET, n_mfcc=13)
        return mfcc.mean(axis=1)
    except Exception as e:
        print(f"❌ خطأ في استخراج المميزات من {path}: {e}")
        return None


def cosine_similarity(a, b):
    """تشابه كوني بين متجهين"""
    a = np.array(a, dtype=float)
    b = np.array(b, dtype=float)
    na = np.linalg.norm(a)
    nb = np.linalg.norm(b)
    if na == 0 or nb == 0:
        return 0.0
    return float(np.dot(a, b) / (na * nb))


def save_result(verified, score, target_id, source):
    """حفظ نتيجة التحقق لقراءة PHP"""
    data = {
        "verified": bool(verified),
        "matched_id": target_id if verified else None,
        "score": float(score) if score is not None else None,
        "threshold": float(THRESHOLD),
        "source": source,  # "local" أو "csv"
        "timestamp": time.time(),
    }
    with open(RESULT_FILE, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)


def load_voices_from_csv():
    """تحميل بصمات المستخدمين القدامى من database.csv"""
    if not os.path.exists(CSV_FILE):
        print("⚠️ ملف database.csv غير موجود، لن يتم تحميل أصوات قديمة.")
        return

    with open(CSV_FILE, newline="", encoding="utf-8") as f:
        reader = csv.DictReader(f)
        for row in reader:
            user_id = str(row.get("ID") or row.get("id") or "").strip()
            voice_link = (row.get("Voice_Link") or row.get("voice_link") or "").strip()

            if not user_id or not voice_link:
                continue
            if user_id in csv_voice_db:
                continue

            audio_path = download_audio_to_cache(user_id, voice_link)
            if audio_path is None:
                continue

            feat = extract_voice_features(audio_path)
            if feat is None:
                continue

            csv_voice_db[user_id] = feat
            print(f"🎧 تم حفظ بصمة صوتية (من CSV/ملف) للمستخدم: {user_id}")

    print(f"✅ تم تجهيز أصوات CSV. عدد المستخدمين: {len(csv_voice_db)}")


# تحميل بيانات القدامى عند تشغيل السكربت
load_voices_from_csv()

# --------------------------
# دالة التحقق الرئيسية
# --------------------------
def verify_voice(audio_path):
    """
    التحقق الصوتي:
    1) أولاً نحاول نستخدم الملف المحلي voices/<id>.wav (مستخدم جديد مسجّل عندكم).
    2) لو ما وجدناه، نرجع لبصمة CSV (مستخدم قديم).
    """
    if not audio_path:
        save_result(False, None, None, "none")
        return "⚠️ سجّل صوتك أولاً من الميكروفون."

    target_id = get_target_id()
    if not target_id:
        save_result(False, None, None, "none")
        return "⚠️ لا يوجد رقم هوية مستهدف. تأكدي أن auth_target.json تم إنشاؤه من PHP."

    # نقرأ البصمة من التسجيل الحالي
    cur_feat = extract_voice_features(audio_path)
    if cur_feat is None:
        save_result(False, None, None, "none")
        return "⚠️ تعذّر قراءة تسجيل الصوت الحالي."

    source_used = None
    ref_feat = None

    # 1) نحاول أولاً بصمة محلية من مجلد voices (مستخدم جديد مسجّل صوت)
    local_path = os.path.join(VOICES_DIR, f"{target_id}.wav")
    if os.path.exists(local_path):
        print(f"📂 تم العثور على بصمة محلية للمستخدم {target_id}: {local_path}")
        ref_feat = extract_voice_features(local_path)
        source_used = "local"

    # 2) لو ما فيه ملف محلي أو فشلنا في قراءته، نرجع للـ CSV
    if ref_feat is None and target_id in csv_voice_db:
        print(f"📄 استخدام بصمة من CSV للمستخدم {target_id}")
        ref_feat = csv_voice_db[target_id]
        source_used = "csv"

    # 3) لا بصمة محلية ولا CSV
    if ref_feat is None:
        save_result(False, None, None, "none")
        return (
            "⚠️ لا توجد بصمة صوتية مسجلة لهذا المستخدم.\n"
            "إذا كان جديدًا سجّل له بصمة من شاشة التسجيل، وإذا كان قديمًا تأكدي أن بياناته موجودة في CSV."
        )

    # حساب التشابه
    score = cosine_similarity(cur_feat, ref_feat)
    print(f"📊 تطابق المستخدم {target_id} (المصدر: {source_used}): {score:.3f}")

    verified = score >= THRESHOLD
    save_result(verified, score, target_id if verified else None, source_used)

    # نص النتيجة في واجهة Gradio
    src_ar = "البصمة المسجّلة في النظام" if source_used == "local" else "بصمة CSV القديمة"

    if verified:
        return (
            f"✔️ الصوت مطابق لصاحب الحساب.\n"
            f"🆔 رقم الهوية: {target_id}\n"
            f"📎 مصدر البصمة: {src_ar}\n"
            f"🔎 نسبة التطابق: {score:.2f} (≥ {THRESHOLD})"
        )
    else:
        return (
            "❌ الصوت غير مطابق لصاحب هذا الحساب.\n"
            f"📎 مصدر البصمة: {src_ar}\n"
            f"🔎 نسبة التطابق: {score:.2f} (< {THRESHOLD})"
        )


# --------------------------
# واجهة Gradio
# --------------------------
title = "🔐 التحقق الصوتي من هوية المستخدم (جديد + قديم)"
description = (
    "سجّل مقطعًا صوتيًا قصيرًا، وسيتم مقارنته إمّا بالبصمة الصوتية المسجلة في مجلد voices/ "
    "للمستخدمين الجدد، أو بالبصمة القادمة من ملف CSV للمستخدمين القدامى."
)

audio_input = gr.Audio(
    sources=["microphone"],
    type="filepath",
    label="🎤 سجّل صوتك من الميكروفون"
)

result_box = gr.Textbox(label="📌 النتيجة", lines=3)

demo = gr.Interface(
    fn=verify_voice,
    inputs=audio_input,
    outputs=result_box,
    title=title,
    description=description,
)

demo.launch(server_name="127.0.0.1", server_port=7862)

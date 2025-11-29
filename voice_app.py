import gradio as gr
import librosa
import numpy as np
import json
import time
import os

# ===== إعداد مسار ملف نتيجة التحقق الصوتي =====
# هذا يضمن أن voice_result.json ينحفظ داخل مجلد absher نفسه
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
RESULT_FILE = os.path.join(BASE_DIR, "voice_result.json")


def save_voice_result(verified, similarity=None, threshold=None):
    """
    تخزين نتيجة التحقق الصوتي في ملف JSON
    تُقرأ لاحقًا من PHP.
    """
    data = {
        "verified": bool(verified),
        "similarity": float(similarity) if similarity is not None else None,
        "threshold": float(threshold) if threshold is not None else None,
        "timestamp": time.time()
    }
    with open(RESULT_FILE, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False)


# ===== دالة التحقق من تطابق الصوت =====
def verify_audio(ref_audio, live_audio, threshold=0.80):
    """
    ref_audio  = مسار ملف الصوت المرفوع (Upload)
    live_audio = مسار الصوت المسجَّل من المايك (Microphone)
    """

    if ref_audio is None or live_audio is None:
        # نعتبرها فشل ونحفظ النتيجة
        save_voice_result(False)
        return "⚠️ رجاءً ارفعي الصوت المرجعي ثم سجّلي الصوت الجديد من المايك."

    # دالة مساعدة لتحويل الصوت إلى تمثيل عددي بسيط باستخدام MFCC
    def get_emb(path, target_sr=16000):
        y, sr = librosa.load(path, sr=target_sr)
        mfcc = librosa.feature.mfcc(y=y, sr=target_sr, n_mfcc=20)
        return np.mean(mfcc, axis=1)

    emb_ref = get_emb(ref_audio)
    emb_live = get_emb(live_audio)

    # نحسب التشابه الكوني بين التمثيلين
    def cosine(a, b):
        a = a / (np.linalg.norm(a) + 1e-8)
        b = b / (np.linalg.norm(b) + 1e-8)
        return float(np.dot(a, b))

    sim = cosine(emb_ref, emb_live)
    same = sim >= threshold

    # نحفظ النتيجة في ملف JSON عشان الـ PHP يقرأها
    save_voice_result(same, sim, threshold)

    if same:
        result = "✅ الصوتان متشابهان (غالبًا نفس المتحدث)"
    else:
        result = "❌ الصوتان غير متشابهين (غالبًا متحدث مختلف)"

    return f"{result}\nSimilarity = {sim:.3f}  (الحد = {threshold})"


# ===== واجهة Gradio =====

ref_audio_input = gr.Audio(
    label="الصوت المرجعي (Upload)",
    type="filepath",
    sources=["upload"]
)

live_audio_input = gr.Audio(
    label="الصوت الجديد (Microphone)",
    type="filepath",
    sources=["microphone"]
)

demo = gr.Interface(
    fn=verify_audio,
    inputs=[ref_audio_input, live_audio_input],
    outputs=gr.Textbox(label="نتيجة التحقق"),
    title="التحقق من تطابق الصوت",
    description="يقارن بين الصوت المرفوع والصوت المُسجَّل من المايك."
)

if __name__ == "__main__":
    # نفس البورت المستخدم في verify_delegation_voice.php
    demo.launch(server_name="127.0.0.1", server_port=7860)

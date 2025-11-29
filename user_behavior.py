import pandas as pd
import numpy as np
from sklearn.ensemble import IsolationForest
import sys
import json

np.random.seed(42)

# 1) تدريب موديل على بيانات تجريبية (baseline)
def train_model():
    data = {
        'User_ID': [1, 2, 3, 4],
        'App_Usage_Time_min_per_day': [400, 50, 600, 300],
        'Screen_On_Time_hours_per_day': [8, 1.5, 10, 5],
        'Data_Usage_MB_per_day': [1500, 100, 2000, 800],
    }

    df = pd.DataFrame(data)

    df['Keyboard_Pressures_per_min'] = np.random.randint(50, 300, size=len(df))
    df['Mouse_Clicks_per_min'] = np.random.randint(10, 100, size=len(df))
    df['Failed_Logins'] = np.random.randint(0, 5, size=len(df))
    df['Files_Downloaded_per_min'] = np.random.randint(0, 20, size=len(df))
    df['Files_Uploaded_per_min'] = np.random.randint(0, 10, size=len(df))
    df['Navigation_Speed'] = np.random.uniform(0.5, 3.0, size=len(df))
    df['Tabs_Opened_Quickly'] = np.random.randint(1, 30, size=len(df))

    features = [
        'App_Usage_Time_min_per_day',
        'Screen_On_Time_hours_per_day',
        'Data_Usage_MB_per_day',
        'Keyboard_Pressures_per_min',
        'Mouse_Clicks_per_min',
        'Failed_Logins',
        'Files_Downloaded_per_min',
        'Files_Uploaded_per_min',
        'Navigation_Speed',
        'Tabs_Opened_Quickly'
    ]

    X = df[features]

    model = IsolationForest(contamination=0.3, random_state=42)
    model.fit(X)

    return model, features


def main():
    """
    نتوقع أن السكربت ينادى كذا:

    python user_behavior.py <user_id> <AppUsage> <ScreenOn> <DataUsage>
                             <Keyboard> <Mouse> <FailedLogins>
                             <Downloads> <Uploads> <NavSpeed> <TabsQuickly>

    يعني: 1 + 10 = 11 قيمة بعد اسم الملف
    """

    if len(sys.argv) != 12:
        # نرجع خطأ بصيغة JSON عشان PHP يفهم
        print(json.dumps({
            "error": "Expected 11 arguments: user_id + 10 features"
        }, ensure_ascii=False))
        sys.exit(1)

    # قراءة القيم
    user_id = int(sys.argv[1])

    # 10 ميزات بالترتيب
    values = list(map(float, sys.argv[2:]))

    # نفكّها في متغيّرات واضحة
    (app_usage_min,
     screen_on_hours,
     data_usage_mb,
     keyboard_pressures,
     mouse_clicks,
     failed_logins,
     downloads_per_min,
     uploads_per_min,
     nav_speed,
     tabs_quickly) = values

    # تدريب الموديل على البيانات الأساسية
    model, features = train_model()

    # تجهيز بيانات المستخدم الجديد على شكل (1, 10)
    X_new = np.array(values).reshape(1, -1)

    # prediction:  1 = عادي،  -1 = مشبوه (من الموديل)
    pred = model.predict(X_new)[0]
    suspicious_ml = bool(pred == -1)

    # ✅ قواعد يدوية إضافية: لو الأرقام مجنونة نعتبرها سلوك مشبوه
    rule_suspicious = (
        app_usage_min > 1000 or        # أكثر من 16 ساعة استخدام في اليوم
        screen_on_hours > 12 or        # الشاشة شغّالة أغلب اليوم
        data_usage_mb > 4000 or        # استهلاك بيانات ضخم
        failed_logins > 3 or           # محاولات فشل كثيرة
        downloads_per_min > 15 or      # تحميل ملفات بشكل مبالغ
        uploads_per_min > 8 or         # رفع ملفات كثير
        tabs_quickly > 25              # فتح خدمات كثيرة بسرعة
    )

    # السلوك مشبوه إذا أحد الشرطين (الموديل أو القاعدة) تحقّق
    is_suspicious = bool(suspicious_ml or rule_suspicious)

    # نرجّع score (كل ما كان أقل يكون أغرب/أخطر غالباً)
    score = float(model.decision_function(X_new)[0])

    result = {
        "user_id": user_id,
        "suspicious": is_suspicious,
        "score": score,
        "ml_flag": suspicious_ml,
        "rule_flag": rule_suspicious
    }

    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()

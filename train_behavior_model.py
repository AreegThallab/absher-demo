import pandas as pd
from sklearn.preprocessing import StandardScaler
from sklearn.svm import OneClassSVM
import joblib

# مسار ملف التدريب
DATA_PATH = "dataset/full_training_data.csv"

df = pd.read_csv(DATA_PATH)

# تأكد الأعمدة موجودة
required_cols = [
    "pages_last_30s",
    "avg_page_interval",
    "avg_mouse_speed",
    "files_last_60s",
    "size_last_60s",
    "session_duration",
    "unique_pages_count",
    "click_rate",
    "idle_time"
]

df = df[required_cols]

# --- تجهيز البيانات ---
scaler = StandardScaler()
X_scaled = scaler.fit_transform(df)

# --- تدريب المودل ---
model = OneClassSVM(kernel="rbf", nu=0.05, gamma="scale")
model.fit(X_scaled)

# --- حفظ المودل والسكيلر ---
joblib.dump(model, "behavior_model.pkl")
joblib.dump(scaler, "behavior_scaler.pkl")

print("✔️ Training complete")
print("✔️ Saved: behavior_model.pkl + behavior_scaler.pkl")

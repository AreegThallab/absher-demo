import sys
import json
import joblib

MODEL_PATH = "behavior_model.pkl"
SCALER_PATH = "behavior_scaler.pkl"

def main():
    # نتوقع 10 arguments: user_id + 9 features
    if len(sys.argv) != 11:
        print(json.dumps({
            "error": "expected 10 arguments (user_id + 9 features)",
            "got": len(sys.argv) - 1
        }))
        return

    user_id = sys.argv[1]

    try:
        pages_last_30s      = float(sys.argv[2])
        avg_page_interval   = float(sys.argv[3])
        avg_mouse_speed     = float(sys.argv[4])
        files_last_60s      = float(sys.argv[5])
        size_last_60s       = float(sys.argv[6])
        session_duration    = float(sys.argv[7])
        unique_pages_count  = float(sys.argv[8])
        click_rate          = float(sys.argv[9])
        idle_time           = float(sys.argv[10])
    except ValueError:
        print(json.dumps({"error": "all features must be numeric"}))
        return

    feature_row = [[
        pages_last_30s,
        avg_page_interval,
        avg_mouse_speed,
        files_last_60s,
        size_last_60s,
        session_duration,
        unique_pages_count,
        click_rate,
        idle_time
    ]]

    # نحمّل المودل والـ scaler
    try:
        model = joblib.load(MODEL_PATH)
        scaler = joblib.load(SCALER_PATH)
    except Exception as e:
        print(json.dumps({"error": f"failed to load model or scaler: {e}"}))
        return

    try:
        X_scaled = scaler.transform(feature_row)
        pred = model.predict(X_scaled)[0]
        score = float(model.decision_function(X_scaled)[0])
    except Exception as e:
        print(json.dumps({"error": f"failed to run model: {e}"}))
        return

    status = "Normal" if pred == 1 else "Anomaly"

    print(json.dumps({
        "user_id": user_id,
        "status": status,
        "score": score,
        "features": {
            "pages_last_30s": pages_last_30s,
            "avg_page_interval": avg_page_interval,
            "avg_mouse_speed": avg_mouse_speed,
            "files_last_60s": files_last_60s,
            "size_last_60s": size_last_60s,
            "session_duration": session_duration,
            "unique_pages_count": unique_pages_count,
            "click_rate": click_rate,
            "idle_time": idle_time
        }
    }))

if __name__ == "__main__":
    main()

from flask import Flask, request, jsonify
import subprocess
import json

app = Flask(__name__)

# هذا هو ملف الذكاء المستخدم لتحليل السلوك
PYTHON_BEHAVIOR_SCRIPT = "user_behavior.py"


@app.route("/analyze", methods=["POST"])
def analyze_behavior():
    try:
        data = request.json

        user_id = data.get("user_id")
        metrics = data.get("metrics")

        if user_id is None or metrics is None:
            return jsonify({"error": "missing data"}), 400

        args = [
            "python",
            PYTHON_BEHAVIOR_SCRIPT,
            str(user_id),

            str(metrics['app_usage_min']),
            str(metrics['screen_on_hours']),
            str(metrics['data_usage_mb']),
            str(metrics['keyboard_pressures']),
            str(metrics['mouse_clicks']),
            str(metrics['failed_logins']),
            str(metrics['downloads_per_min']),
            str(metrics['uploads_per_min']),
            str(metrics['nav_speed']),
            str(metrics['tabs_quickly'])
        ]

        result = subprocess.run(args, capture_output=True, text=True)

        try:
            output_json = json.loads(result.stdout)
        except:
            output_json = {"error": "Invalid output from model", "raw": result.stdout}

        return jsonify(output_json)

    except Exception as e:
        return jsonify({"error": str(e)}), 500


if __name__ == "__main__":
    print("🔥 User Behavior Server is running on http://127.0.0.1:5051")
    app.run(host="127.0.0.1", port=5051)

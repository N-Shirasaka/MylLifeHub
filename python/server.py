from http.server import BaseHTTPRequestHandler, HTTPServer
import json
from analysis import analyze_routines


class AnalysisHandler(BaseHTTPRequestHandler):

    def do_GET(self):
        if self.path == "/analysis":
            try:
                # Pythonで分析を実行
                result = analyze_routines()

                # JSON形式に変換
                response = json.dumps(result, ensure_ascii=False).encode("utf-8")

                self.send_response(200)
                self.send_header("Content-Type", "application/json; charset=utf-8")
                self.end_headers()
                self.wfile.write(response)

            except Exception:
                error = json.dumps({"error": "分析処理に失敗しました"}).encode("utf-8")
                self.send_response(500)
                self.send_header("Content-Type", "application/json; charset=utf-8")
                self.end_headers()
                self.wfile.write(error)

        else:
            self.send_error(404)


server = HTTPServer(("0.0.0.0", 5000), AnalysisHandler)

print("Python APIサーバーを起動しました", flush=True)

server.serve_forever()

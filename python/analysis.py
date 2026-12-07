import os
import pymysql
import json
from collections import defaultdict


def analyze_routines():

    connection = pymysql.connect(
        host=os.getenv("DB_HOST", "db"),
        port=3306,
        user=os.getenv("DB_USER", "mylifehub_user"),
        password=os.environ["DB_PASSWORD"],
        database=os.getenv("DB_NAME", "mylifehub"),
        charset="utf8mb4",
    )

    try:
        sql = """
        SELECT
            h.task_date,
            t.title,
            h.weight,
            h.is_completed
        FROM routine_task_history AS h
        INNER JOIN routine_tasks AS t
            ON h.routine_task_id = t.id
        ORDER BY h.task_date;
        """

        with connection.cursor() as cursor:
            cursor.execute(sql)
            rows = cursor.fetchall()

    finally:
        connection.close()

    monthly_data = defaultdict(lambda: {"total": 0, "completed": 0})

    yearly_data = defaultdict(lambda: {"total": 0, "completed": 0})

    item_data = defaultdict(lambda: {"total": 0, "completed": 0})

    # 1回のループで3種類の集計を行う
    for row in rows:
        task_date = row[0]
        title = row[1]
        weight = row[2]
        is_completed = row[3]

        month = task_date.strftime("%Y-%m")
        year = task_date.strftime("%Y")

        monthly_data[month]["total"] += weight
        yearly_data[year]["total"] += weight
        item_data[title]["total"] += weight

        if is_completed:
            monthly_data[month]["completed"] += weight
            yearly_data[year]["completed"] += weight
            item_data[title]["completed"] += weight

    # 達成率を計算する関数
    def calculate_rate(data):
        total = data["total"]
        completed = data["completed"]

        if total == 0:
            return 0

        return round(completed / total * 100)

    result = {"monthly": [], "yearly": [], "items": []}

    # 月別達成率
    for month, data in sorted(monthly_data.items()):
        result["monthly"].append(
            {
                "period": month,
                "rate": calculate_rate(data),
                "total": data["total"],
                "completed": data["completed"],
            }
        )

    # 年間達成率
    for year, data in sorted(yearly_data.items()):
        result["yearly"].append(
            {
                "year": year,
                "rate": calculate_rate(data),
                "total": data["total"],
                "completed": data["completed"],
            }
        )

    # 項目別達成率
    for title, data in sorted(item_data.items()):
        result["items"].append(
            {
                "title": title,
                "rate": calculate_rate(data),
                "total": data["total"],
                "completed": data["completed"],
            }
        )

    return result


if __name__ == "__main__":
    print(json.dumps(analyze_routines(), ensure_ascii=False))

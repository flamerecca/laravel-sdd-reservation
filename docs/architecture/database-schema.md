# 餐廳訂位系統 資料庫 Schema 設計

本文件由 [architecture.md](../architecture.md) 第 3 節拆出，業務規則見 [PRD.md](../PRD.md)。

## 1. 資料表

`restaurant_settings`，一個 Team 一筆

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint 唯一 | 外鍵至 teams |
| slug | string 唯一 | 公開網址代稱 |
| timezone | string | 預設 `Asia/Taipei` |
| slot_minutes | smallint | 時段間隔，預設 30 |
| dining_minutes | smallint | 用餐時長，預設 90 |
| min_lead_minutes | smallint | 最短提前時間，預設 120 |
| cancel_cutoff_minutes | smallint | 顧客可取消的截止時間，預設 240 |
| booking_window_days | smallint | 可預訂天數，預設 60 |

`dining_tables`

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint | 外鍵 |
| label | string | 桌號，同一 Team 內唯一 |
| capacity | smallint | 容納人數 1 至 20 |
| combine_group | string 可空 | 併桌群組代號，同值的桌位可互相併桌，空值表示不可併桌 |
| is_active | boolean | 是否啟用 |

`service_periods`

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint | 外鍵 |
| weekday | tinyint | 0 週日至 6 週六 |
| opens_at | time | 開始時間 |
| closes_at | time | 結束時間，最後可訂起始時間為 closes_at 減去用餐時長 |

`closed_dates`

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint | 外鍵 |
| date | date | 休息日，同一 Team 內唯一 |
| reason | string 可空 | 原因 |

`reservations`

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint | 外鍵 |
| seating_type | string | 見第 2 節 `SeatingType` |
| reference_code | string 唯一 | 8 碼英數字 |
| starts_at | datetime | 起始時間，存 UTC |
| ends_at | datetime | 結束時間，存 UTC |
| party_size | smallint | 人數 1 至 12 |
| guest_name | string | 顧客姓名 |
| guest_phone | string | 正規化後的電話 |
| guest_email | string 可空 | 電子郵件 |
| notes | text 可空 | 備註 |
| status | string | 見第 2 節列舉 |
| cancelled_at | datetime 可空 | 取消時間 |
| created_at, updated_at | timestamp | 時間戳記 |

`reservation_histories`

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint | 外鍵 |
| reservation_id | bigint | 外鍵至 reservations |
| payload | json | 整筆紀錄內容，格式見下方 |
| created_at | timestamp | 發生時間，此表沒有 updated_at |

`payload` 的格式：

```json
{
  "event": "StatusChanged",
  "actor": {"type": "staff", "id": 7},
  "from": {"status": "Confirmed"},
  "to": {"status": "Cancelled"}
}
```

- `event` 為第 2 節 `ReservationHistoryEvent` 的值。
- `actor.type` 為 `guest`、`staff`、`system`，`actor.id` 是員工的 user id，顧客與系統為 `null`。
- `from` 與 `to` 只放變更的內容，建立事件的 `from` 為 `null`。
- `actor.id` 不是外鍵，所以使用者被刪除後，紀錄仍保有當時的 user id。

索引：`team_id, reservation_id, created_at` 複合索引。事件與操作者在 JSON 內，不能直接以一般索引篩選，目前只依訂位單查詢，不需要。此表只新增，不更新也不刪除。

索引：`reservations` 建立 `team_id, guest_phone, starts_at` 複合索引，以及 `team_id, starts_at, ends_at` 複合索引。

`reservation_tables`，訂位單與桌位的多對多關聯

| 欄位 | 型別 | 說明 |
| :--- | :--- | :--- |
| id | bigint | 主鍵 |
| team_id | bigint | 外鍵 |
| reservation_id | bigint | 外鍵至 reservations，刪除訂位時連帶刪除 |
| dining_table_id | bigint | 外鍵至 dining_tables |

唯一索引：`reservation_id, dining_table_id`。另建 `team_id, dining_table_id` 複合索引，衝突檢查時以此表關聯 `reservations` 的 `starts_at` 與 `ends_at`。

## 2. 列舉

`ReservationStatus`：`Confirmed`、`Seated`、`Completed`、`Cancelled`、`NoShow`。占用桌位的狀態為 `Confirmed` 與 `Seated`。

`SeatingType`：`Single`、`Combined`、`Split`。

`ReservationHistoryEvent`：`Created`、`StatusChanged`、`TableReassigned`。歷史紀錄中換桌的 `from_value` 與 `to_value` 以桌號陣列表示，例如 `{"tables":["T2"],"seating_type":"Single"}`。

## 3. 實體關聯圖

```mermaid
erDiagram
    TEAM ||--|| RESTAURANT_SETTINGS : has
    TEAM ||--o{ DINING_TABLE : owns
    TEAM ||--o{ SERVICE_PERIOD : defines
    TEAM ||--o{ CLOSED_DATE : defines
    TEAM ||--o{ RESERVATION : receives
    RESERVATION ||--|{ RESERVATION_TABLE : uses
    DINING_TABLE ||--o{ RESERVATION_TABLE : assigned
    RESERVATION ||--o{ RESERVATION_HISTORY : logs
```

# 需求追溯矩陣

本表把 [PRD.md](PRD.md) 的每條業務規則，對應到實作入口、API 契約的 `operationId`，以及 [acceptance/reservation.md](acceptance/reservation.md) 的驗收情境。新增或修改規則時，先改 PRD，再回到這裡確認每條規則都至少有一個情境。表中「尚無」代表缺口，必須補上才算規格完整。

## 1. 規則對照

| PRD 章節 | 規則 | 入口 | 驗收情境 |
| :--- | :--- | :--- | :--- |
| 4.1 | 桌位新增、人數 1 至 20 | 後台桌位管理 | MG-01、MG-03 |
| 4.1 | 桌號同餐廳內唯一 | 後台桌位管理 | MG-02 |
| 4.1 | 營業時段同日不得重疊 | 後台營業時段管理 | MG-04、MG-05、MG-09 |
| 4.1 | 休息日不開放訂位 | 後台休息日管理 | AV-02、MG-06 |
| 4.1 | 有未來訂位的桌位不可刪除，只能停用 | 後台桌位管理 | ST-06 |
| 4.1 | 併桌群組設定 | 後台桌位管理 | MG-07、ST-08 |
| 4.1 | 管理功能需要 `table:manage` | 後台 | MG-08 |
| 4.2 | 時間點可訂條件，含營業時段、休息日、最短提前時間、桌位空閒 | `getAvailability` | AV-01、AV-02、AV-03、AV-04、BD-01、BD-02、BD-07、BD-08 |
| 4.2 | 單桌最小適配 | `getAvailability`、`createReservation` | AV-09、RS-01、RS-02 |
| 4.2 | 單桌不足時建議併桌 | `getAvailability`、`createReservation` | AV-05、RS-11、RS-12、RS-13 |
| 4.2 | 併桌不足時建議拆桌，最多 3 張 | `getAvailability`、`createReservation` | AV-07、RS-14、RS-15 |
| 4.2 | 三種型態都不可行時不列出 | `getAvailability` | AV-08、RS-03 |
| 4.2 | 每個時間點標明座位型態與桌數 | `getAvailability` | AV-05、AV-07、AV-09 |
| 4.2 | 可預訂範圍 60 天 | `getAvailability` | AV-06、BD-05、BD-06 |
| 4.3 | 成功建立並分配桌位、產生代碼 | `createReservation` | RS-01、RS-02 |
| 4.3 | 必填欄位 | `createReservation` | RS-08 |
| 4.3 | 營業時段外不可訂 | `createReservation` | RS-09、MG-06、BD-08 |
| 4.3 | 同電話同日最多 2 筆 | `createReservation` | RS-05、RS-06、BD-13 |
| 4.3 | 人數上限 12 | `createReservation` | RS-07、BD-09、BD-10 |
| 4.3 | 並行搶桌只有一位成功 | `createReservation` | RS-04、RS-16 |
| 4.3 | 建議後確認座位型態 | `createReservation` | RS-11、RS-12、RS-13、RS-21、BD-12 |
| 4.3 | 失敗時列出附近時間 | `createReservation` | RS-03、RS-17、RS-18、RS-19、RS-20 |
| 4.4 | 以代碼加電話後四碼查詢 | `getReservation` | LK-01、LK-02、BD-17 |
| 4.4 | 截止前可取消，之後不可 | `cancelReservation` | CN-01、CN-02、BD-03、BD-04 |
| 4.4 | 非 `Confirmed` 不可取消 | `cancelReservation` | CN-03 |
| 4.5 | 依日期與狀態篩選列表 | 後台訂位單列表 | MG-10 |
| 4.5 | 合法與非法的狀態轉換 | 後台訂位單詳情 | ST-01、ST-02、BD-14、BD-15 |
| 4.5 | 換桌與座位型態變更 | 後台訂位單詳情 | ST-03、ST-04、ST-07、ST-08 |
| 4.5 | 租戶隔離 | 全部 | ST-05、HI-08 |
| 4.6 | 建立、變更狀態、換桌都留下紀錄 | 全部 Action | HI-01、HI-02、HI-03、HI-04 |
| 4.6 | 被拒絕的操作不留紀錄 | 全部 Action | HI-05 |
| 4.6 | 紀錄不可修改刪除、取消後仍可檢視 | 後台訂位單詳情 | HI-06、HI-07 |
| 5 | 一致性，同桌同時段不重疊 | `createReservation`、換桌 | RS-04、RS-16 |
| 5 | 時區 | 全部 API | BD-19 |
| 5 | 隱私，電話遮蔽 | 全部 API | RS-01 |
| 5 | 速率限制 | 全部 API | BD-16、SEC-01、SEC-02 |
| 5 | 安全，跨餐廳存取 | `getReservation`、`cancelReservation` | SEC-03、SEC-04 |
| 5 | 安全，防止重複送出 | `createReservation` | SEC-05，待確認 |
| 5 | 安全，不洩漏多餘欄位與內部資訊 | 全部 API | SEC-06、SEC-11 |
| 5 | 安全，非預期欄位與惡意輸入 | `createReservation` | SEC-07、SEC-08、SEC-09 |
| 5 | 安全，員工功能需登入 | 後台 | SEC-10 |
| 5 | 效能 P95 低於 300 毫秒 | `getAvailability` | 尚無，改由 [workflow.md](workflow.md) 的效能驗證處理 |

## 2. 契約與情境對照

| `operationId` | 成功情境 | 錯誤情境 |
| :--- | :--- | :--- |
| `getAvailability` | AV-01、AV-05、AV-07、AV-09、BD-05 | AV-06、BD-06、BD-11、BD-16、SEC-01、SEC-02 |
| `createReservation` | RS-01、RS-02、RS-12、RS-14、BD-07、BD-09 | RS-03、RS-05、RS-07、RS-08、RS-09、RS-11、RS-15、BD-08、BD-10、BD-12、BD-16、SEC-05、SEC-07、SEC-08、SEC-09、SEC-11 |
| `getReservation` | LK-01、SEC-06 | LK-02、BD-17、SEC-01、SEC-03 |
| `cancelReservation` | CN-01、BD-03 | CN-02、CN-03、BD-04、SEC-04 |

契約錯誤類型與情境的對應見 [api/governance.md](api/governance.md) 的錯誤目錄。

## 3. 維護規則

- 每個驗收情境編號都必須出現在本表至少一次，每條 PRD 規則都必須有至少一個情境。
- 修改情境編號時同步更新本表，編號不重複使用。
- 本表與驗收規格是否一致，目前靠人工核對，尚未自動化。[workflow.md](workflow.md) 的 CI 規劃已列為待辦，做法是比對驗收規格的情境標題編號與本表出現的編號。

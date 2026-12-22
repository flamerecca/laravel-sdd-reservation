# 訂位系統驗收規格

格式採情境、操作、驗證三段式，對應測試的 Arrange、Act、Assert。業務規則出處見 [PRD.md](../PRD.md)，API 欄位見 [api/openapi.yaml](../api/openapi.yaml)。

共同前提：基準資料與固定時間見 [test-data.md](../test-data.md)。情境內明確寫出的設定，優先於基準資料。需求與情境的對應見 [traceability.md](../traceability.md)。編號 RS-10 與 BD-18 原為確認信情境，功能已移除，編號不重用，以免其他文件的引用錯位。

## 檔案索引

| 檔案 | 主題 | 編號前綴 | 情境數 |
| :--- | :--- | :--- | :--- |
| [availability.md](availability.md) | 查詢可訂時段 | AV | 9 |
| [create-reservation.md](create-reservation.md) | 建立訂位 | RS | 20 |
| [lookup-cancel.md](lookup-cancel.md) | 查詢與取消訂位 | LK、CN | 5 |
| [staff-reservations.md](staff-reservations.md) | 員工管理訂位 | ST | 8 |
| [history.md](history.md) | 訂位歷史紀錄 | HI | 8 |
| [management.md](management.md) | 桌位與營業時段管理 | MG | 10 |
| [boundary.md](boundary.md) | 邊界與非功能情境 | BD | 18 |
| [security.md](security.md) | 資安情境 | SEC | 11 |

新增情境時，依主題放入對應檔案，編號沿用該前綴的下一號，並同步更新 [traceability.md](../traceability.md)。

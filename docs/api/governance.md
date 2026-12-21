# API 契約治理

本文件規範 [openapi.yaml](openapi.yaml) 的版本、變更與錯誤處理方式。契約本身是欄位定義的唯一真實來源，本文件只定義管理規則。

## 1. 版本政策

| 層級 | 位置 | 何時變動 |
| :--- | :--- | :--- |
| 路徑主版本 | `/api/v1` | 只在出現破壞性變更時升為 `v2`，舊版至少並行維護一個發行週期 |
| 契約版本 | `info.version`，語意化版本 | 向後相容的新增升小版本，只改文字或 example 升修訂版本 |
| 變更紀錄 | `info.description` 內的變更紀錄一節 | 只保留最新版本的一段，每次升版時取代前一段，註明是否為破壞性變更 |

## 2. 什麼算破壞性變更

| 變更 | 是否破壞 |
| :--- | :--- |
| 移除或重新命名欄位、路徑、參數 | 是 |
| 請求新增必填欄位 | 是 |
| 收窄請求欄位的允許範圍，例如縮小列舉 | 是 |
| 回應欄位型別改變，或移除回應欄位 | 是 |
| 既有狀態碼的語意改變 | 是 |
| 回應新增必填欄位 | 否，但客戶端必須容忍未知欄位 |
| 請求新增選填欄位 | 否 |
| 新增 endpoint、新增錯誤類型 | 否，但客戶端必須能處理未知的錯誤類型 |
| 只改說明文字或 example | 否 |

回應新增必填欄位在嚴格驗證的客戶端可能失敗，所以每次發生都要在變更紀錄註明，通知前端重新生成 SDK。

## 3. 變更流程

1. 先改 [PRD.md](../PRD.md) 與 [驗收規格](../acceptance/reservation.md)，確認需求。
2. 由契約設計者修改 `openapi.yaml`，執行 Spectral 檢查直到乾淨。
3. 升版並更新變更紀錄，同步 [traceability.md](../traceability.md)。
4. 啟動 Prism 確認新增的 example 可回應。
5. 執行契約測試，確認實作與契約一致。
6. 由漂移複核者確認沒有實作偏離契約。

## 4. 錯誤目錄

所有錯誤採 RFC 9457 Problem Details，Content-Type 為 `application/problem+json`。`type` 的網域目前是佔位值，上線前需替換。

| `type` 結尾 | 狀態碼 | 出現位置 | 附加欄位 | 驗收情境 |
| :--- | :--- | :--- | :--- | :--- |
| `validation-failed` | 422 | 全部 | `errors` | RS-05、RS-07、RS-08、RS-09、AV-06、BD-06、BD-08、BD-10、BD-12 |
| `not-found` | 404 | 全部 | 無 | LK-02、BD-11、BD-17 |
| `slot-unavailable` | 409 | `createReservation` | `nearby_slots` | RS-03、RS-04、RS-15、RS-17、RS-18 |
| `seating-confirmation-required` | 409 | `createReservation` | `suggested_seating_type`、`tables_required` | RS-11、RS-21 |
| `cancellation-cutoff-passed` | 403 | `cancelReservation` | 無 | CN-02、BD-04 |
| `reservation-not-cancellable` | 409 | `cancelReservation` | 無 | CN-03 |
| `too-many-requests` | 429 | 全部 | `Retry-After` 標頭 | BD-16、SEC-01、SEC-02 |
| `internal-error` | 500 | 全部 | 無，不含例外訊息與堆疊 | SEC-11 |

新增錯誤類型時，必須同時補上本表與對應的驗收情境。

## 5. Spectral 規則規劃

目前 `.spectral.yaml` 只使用內建的 `spectral:oas`。下列專案專屬規則列為待辦，落實後才能防止契約品質退化：

| 規則 | 目的 |
| :--- | :--- |
| 每個 operation 必須有 `operationId` 與 `tags` | 讓 SDK 生成與追溯矩陣可對應 |
| 每個 4xx 與 5xx 回應必須使用 `application/problem+json` | 確保錯誤格式一致 |
| 每個成功回應至少一個 example | 讓 Prism 可實測 |
| 所有時間欄位必須使用 `date-time` 格式 | 避免時區歧義 |
| 禁止在回應結構使用 `additionalProperties: true` | 避免意外洩漏欄位 |
| 每個 operation 必須明確宣告 `security`，公開端點寫 `security: []` | 避免新增端點時忘記認證，對應安全條文 |
| 每個公開端點必須宣告 429 回應 | 讓速率限制成為契約的一部分，對應 SEC-01 |
| 字串欄位必須宣告 `maxLength` | 限制輸入長度，對應 SEC-09 |

## 6. 用戶端相容性約定

- 客戶端必須忽略未知的回應欄位。
- 客戶端必須能處理未知的錯誤 `type`，並以狀態碼作為退路。
- 客戶端應傳送 `Accept: application/json`，並以 `Content-Type` 判斷是否為 Problem Details。

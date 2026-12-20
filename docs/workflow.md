# 開發流程與完成定義

本文件說明如何依 SDD 流程開發與驗證本專案，並定義「做完」的標準。規格文件的關係見 [README.md](README.md)。

## 1. 變更順序

任何需求變動都依下列順序進行，不得跳過：

1. 修改 [PRD.md](PRD.md)，必要時修改 [architecture.md](architecture.md) 與 [資料庫 Schema](architecture/database-schema.md)。
2. 修改 [驗收規格](acceptance/reservation.md)，並更新 [traceability.md](traceability.md)。
3. 若影響公開 API，依 [api/governance.md](api/governance.md) 修改契約。
4. 先寫失敗的測試，再實作，直到全部通過。
5. 通過所有檢查後才算完成。

## 2. 指令速查

| 目的 | 指令 |
| :--- | :--- |
| 檢查契約 | `npx @stoplight/spectral-cli lint docs/api/openapi.yaml` |
| 啟動 Mock | `npx @stoplight/prism-cli mock docs/api/openapi.yaml -p 4010` |
| 契約測試 | `php artisan test --compact tests/Feature/Contract` |
| 全部測試 | `php artisan test --compact` |
| 程式碼風格 | `vendor/bin/pint --dirty --format agent` |
| 靜態分析 | `vendor/bin/phpstan analyse` |
| 檢查文件連結 | `python3 ~/.claude/skills/project-spec-writer/scripts/verify_doc_links.py docs` |

## 3. 契約測試約定

- 契約測試使用 Spectator，位於 `tests/Feature/Contract`，契約目錄設定在 `config/spectator.php`。
- 公開 API 路由必須掛在 `api` middleware 群組，否則 Spectator 不會檢查，測試會空驗證。
- 每個 `operationId` 至少一個成功情境與其錯誤情境，並用 `assertValidResponse` 驗證。
- 每個 `operationId` 要有一個刻意不符契約的測試，用 `assertInvalidResponse`，證明驗證確實有運作。
- 對應關係見 [traceability.md](traceability.md) 的契約與情境對照。

## 4. 效能驗證

PRD 的效能需求不屬於一般驗收情境，改以獨立方式驗證。

| 項目 | 規格 |
| :--- | :--- |
| 對象 | `getAvailability` |
| 資料規模 | 50 張桌位，單日 500 筆訂位 |
| 通過標準 | 回應時間 P95 低於 300 毫秒 |
| 執行時機 | 修改選桌邏輯後，以及發布前 |
| 做法 | 以 Seeder 產生資料後重複呼叫 200 次，統計 P95 |

## 5. CI 規劃

目前尚未建立 CI 設定，建議之後建立下列工作，任何一項失敗都不得合併：

| 工作 | 內容 |
| :--- | :--- |
| 契約檢查 | Spectral lint |
| 測試 | 全部 Pest 測試，含契約測試 |
| 風格 | Pint 與 PHPStan |
| 文件 | 連結與錨點檢查 |
| 追溯檢查 | 比對驗收規格的情境編號與 [traceability.md](traceability.md) 是否一致，目前尚未實作 |
| 漂移複核 | 契約有變更時，產生報告供人工複核 |

## 6. 完成定義

一個功能要同時符合下列條件才算完成：

- PRD、驗收規格與追溯矩陣都已更新，且每個情境編號都在矩陣內。
- 若影響 API，契約已升版並更新變更紀錄，Spectral 乾淨。
- 新增或修改的驗收情境都有對應的 Pest 測試，且通過。
- 契約測試通過，沒有未解釋的規格漂移。
- Pint 與 PHPStan 通過。
- 文件連結檢查通過。

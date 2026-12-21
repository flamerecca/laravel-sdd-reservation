# 餐廳訂位系統 系統架構文件

本文件說明技術實作藍圖。業務流程與需求範圍請參考 [PRD.md](PRD.md)，API 細節以 [api/openapi.yaml](api/openapi.yaml) 為唯一真實來源，本文件不重複貼上欄位定義。

## 1. 技術堆疊

| 項目 | 選用技術 |
| :--- | :--- |
| 語言 | PHP 8.5 |
| 框架 | Laravel 13 |
| 後台介面 | Livewire 4 與 Flux UI |
| 認證 | Laravel Fortify，既有 starter kit |
| 租戶 | 既有 Team 模型，一間餐廳等於一個 Team |
| 資料庫 | SQLite 開發與測試，正式環境 PostgreSQL |
| 測試 | Pest 5 |
| 契約 | OpenAPI 3.1，Spectral 檢查，Prism Mock Server |
| 程式碼風格 | Laravel Pint 與 Larastan |

## 2. 核心架構模式

- **租戶隔離**：所有訂位相關資料表都帶 `team_id`，查詢一律透過 Global Scope 限定在目前餐廳。公開 API 以路徑中的餐廳代稱 `slug` 解析出 Team。
- **雙入口**：公開 API 供顧客端與外部整合使用，不需認證。後台以 Livewire 元件供員工使用，沿用 Fortify 登入。
- **Spec-First**：`docs/api/openapi.yaml` 先行，Controller、Form Request 與 API Resource 必須符合契約，由契約測試把關。
- **業務邏輯層**：邏輯放在 Action 類別，Controller 與 Livewire 元件只負責輸入輸出，兩個入口共用同一組 Action。

## 3. 資料庫 Schema 設計

資料表、列舉與實體關聯圖已拆出為獨立文件。

| 文件 | 涵蓋範圍 |
| :--- | :--- |
| [architecture/database-schema.md](architecture/database-schema.md) | `restaurant_settings`、`dining_tables`、`service_periods`、`closed_dates`、`reservations`、`reservation_tables`、`ReservationStatus` 與 `SeatingType` 列舉、實體關聯圖 |

## 4. 模組與元件規劃

### 4.1 模型分層

- `App\Models\RestaurantSetting`
- `App\Models\DiningTable`
- `App\Models\ServicePeriod`
- `App\Models\ClosedDate`
- `App\Models\Reservation`
- `App\Models\ReservationHistory`
- `App\Enums\ReservationStatus`
- `App\Enums\ReservationHistoryEvent`
- `App\Enums\SeatingType`

### 4.2 業務邏輯層

- `App\Actions\Reservations\GetAvailableSlots`
- `App\Actions\Reservations\FindSeatingPlan`，依單桌、併桌、拆桌順序產生座位方案
- `App\Actions\Reservations\FindNearbySlots`，建立訂位失敗時由 `CreateReservation` 呼叫
- `App\Actions\Reservations\CreateReservation`
- `App\Actions\Reservations\CancelReservation`
- `App\Actions\Reservations\TransitionReservationStatus`
- `App\Actions\Reservations\ReassignTable`
- `App\Actions\Reservations\RecordReservationHistory`，由上述四個 Action 呼叫

### 4.3 API 層

- `App\Http\Controllers\Api\V1\AvailabilityController`
- `App\Http\Controllers\Api\V1\ReservationController`
- Form Request 與 API Resource 對應契約 Schema，路由前綴 `/api/v1/restaurants/{slug}`

### 4.4 後台管理介面

- 桌位管理、營業時段管理、休息日管理、訂位單列表與詳情，皆為 Livewire 元件，訂位單詳情頁含歷史紀錄時間軸。

## 5. 待確認事項

- 公開 API 速率限制的實際數值，目前程式暫用查詢與取消每個來源每分鐘 10 次，建立訂位尚未限制，建議建立訂位與查詢各自限制，數值待定，影響 BD-16 與契約的 429。
- 電話遮蔽規則，目前契約對十碼以外的電話格式未定義，且 PRD 寫的是除顧客本人查詢外一律遮蔽，契約卻一律遮蔽，兩者需要對齊。
- 電話與電子郵件的保存期限，以及期限屆滿後是匿名化還是刪除。
- 員工與管理員如何對應 starter kit 的團隊角色，以及 `history:read` 等權限由哪個 Policy 檢查。
- 查詢與取消訂位是否共用同一個速率計數，影響 SEC-01。
- 是否需要防重複送出機制，例如建立訂位的冪等鍵，避免顧客雙擊產生兩筆訂位，影響 SEC-05。
- 前端是否需要取得餐廳設定的公開 endpoint，例如取消截止時間與用餐時長。

## 6. 已確定設計決策

- **最小適配選桌**：選擇容納人數足夠且最小的空閒桌位，同容納人數時取 id 最小者，確保結果可預測，方便測試。理由是業務上避免大桌被小團占用，影響範圍為 `FindSeatingPlan`。
- **座位型態由 `FindSeatingPlan` 統一決定**：`GetAvailableSlots` 與 `CreateReservation` 共用同一個 Action，避免查詢說可訂、建立時卻失敗。優先順序為單桌、併桌、拆桌，同型態內桌數少者優先，其次總容納人數小者，最後桌位 id 序列小者，確保結果可預測。
- **併桌與拆桌採建議後確認**：不自動替顧客決定。`CreateReservation` 收到的 `accepted_seating_types` 預設只含 `Single`，若最佳方案不在其中，回傳 409 並附上建議型態，不寫入任何資料。理由是併桌與拆桌會改變顧客的用餐體驗，需顧客明示同意。
- **併桌群組用欄位表示**：`dining_tables.combine_group` 為可空字串，同值即同群組。教學範例刻意不建獨立資料表，降低複雜度；若未來需要群組名稱或排序再拆表。
- **訂位與桌位改為多對多**：`reservations` 不再直接存桌位，改由 `reservation_tables` 關聯，衝突檢查改為查詢該中介表與訂位時間。單桌訂位只有一筆關聯。
- **多桌鎖定順序固定**：建立與換桌時，候選桌位一律依 id 由小到大 `lockForUpdate`，避免兩個併桌請求互相等待造成死結。
- **防重複訂位用資料庫交易加悲觀鎖**：建立訂位時，在資料庫交易內以 `lockForUpdate` 鎖定該餐廳候選桌位後再確認衝突。選擇悲觀鎖而非唯一索引，是因為時間區間重疊無法用單純唯一索引表達。
- **時間以 UTC 儲存**：資料庫存 UTC，轉換時區只發生在 API 邊界與顯示層，避免夏令時間與跨時區錯誤。
- **顧客不建立帳號**：以訂位代碼加電話後四碼驗證身分，降低訂位門檻，也讓教學範例的認證邏輯聚焦在後台。
- **契約為單一真實來源**：API 欄位名稱與錯誤格式只定義在 OpenAPI，其他文件僅引用。錯誤回應採 RFC 9457 Problem Details 格式。
- **API 版本放在路徑**：使用 `/api/v1`，破壞性變更需升版。
- **歷史紀錄由 Action 層明確寫入**：不用 Model Observer，因為操作者身分與事件語意只有 Action 知道。所有寫入都經過 `RecordReservationHistory`，並與主要變更在同一個資料庫交易內，確保兩者同時成功或同時失敗。
- **歷史紀錄只新增**：`ReservationHistory` 模型禁止更新與刪除，資料表不設 `updated_at`。
- **歷史紀錄不進公開 API**：僅供員工後台使用，故 OpenAPI 契約不變動，也不構成破壞性變更。
- **附近時間重用查詢邏輯**：`FindNearbySlots` 內部呼叫 `GetAvailableSlots`，再依與要求時間的距離篩選與排序，不另寫一套可訂判斷，確保建議的時間點之後必定可被查詢到。範圍 120 分鐘與數量 5 個為 `FindNearbySlots` 的類別常數，不放進資料庫設定。
- **附近時間只在失敗時計算**：成功建立訂位的路徑不增加額外查詢。附近時間是建議，不保證保留，顧客選擇後仍須重新走一次建立流程並可能再次衝突。
- **歷史紀錄整筆存成 JSON**：事件、操作者與變更內容放在單一 `payload` 欄位，模型以取值器提供 `event`、`actor_type`、`actor_id`、`from_value`、`to_value`，程式端用法不變。代價是這些欄位不能直接建索引或篩選，若未來需要跨訂位單查詢某位員工的操作，再評估加入產生欄位或另建索引。操作者 id 不設外鍵，使用者被刪除後仍保留。

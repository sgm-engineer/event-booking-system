# Event Booking System

定員管理・重複申込防止・モック決済機能を備えたイベント予約システムです。
**Clean Architecture（4層構造）** を採用し、ビジネスロジックをフレームワークから完全に分離しています。

## プロジェクト概要

### 背景・目的

このプロジェクトは、以下の目的で設計・実装しました。

1. **Clean Architectureの実践的な理解**
   書籍やチュートリアルで学んだ概念を、実際のLaravelプロジェクトに落とし込むことで、設計原則の本質を理解する

2. **テスタビリティの高いドメインモデル**
   フレームワーク起動なしでビジネスロジックをテストできる構造を実現する

3. **Aggregate設計の実践**
   DDDにおけるAggregate Rootの概念を適用し、整合性の境界を明確にする

### 主な機能

| 機能 | 説明 | ビジネスルール |
|------|------|----------------|
| イベント作成 | タイトル・価格・定員・開催日を指定してイベントを作成 | 定員は1人以上、価格は0以上 |
| 申込 | ユーザーがイベントに申し込む | 定員チェック、重複申込防止、開催前のみ可 |
| キャンセル | 申込をキャンセルする | 開催前のみ可、キャンセル済みは再キャンセル不可 |
| モック決済 | 有料イベントの決済処理（モック実装） | 決済成功時のみ申込確定 |

## 技術スタック

| カテゴリ | 技術 |
|----------|------|
| 言語 | PHP 8.2 |
| フレームワーク | Laravel 12 |
| テスト | PHPUnit 11 |
| アーキテクチャ | Clean Architecture（4層構造） |
| 設計パターン | DDD（Aggregate, Entity, ValueObject, Repository） |

## アーキテクチャ概要

### なぜClean Architectureを選んだか

1. **ビジネスロジックの独立性**
   Laravelに依存しないDomain層を作ることで、フレームワークのバージョンアップや将来的な技術変更に強い構造を実現

2. **テストの高速化**
   Domain層のテストはLaravelを起動せず純粋なPHPとして実行できるため、テストが高速（66テストを0.01秒で実行）

3. **責務の明確化**
   各層の役割が明確になり、「このコードはどこに書くべきか」という判断基準が生まれる

### 4層構造

```
┌─────────────────────────────────────────────────────────┐
│  Presentation層（API Controllers / CLI Commands）       │
│  - HTTPリクエストの受付・レスポンス生成                   │
│  - Artisanコマンドの定義                                │
├─────────────────────────────────────────────────────────┤
│  Application層（UseCases）                              │
│  - ユースケースごとのビジネスフロー制御                   │
│  - トランザクション境界の管理                            │
├─────────────────────────────────────────────────────────┤
│  Domain層（Entities / ValueObjects / Business Rules）   │
│  - ビジネスルールの実装（定員チェック、重複防止など）      │
│  - フレームワーク非依存の純粋なPHP                       │
├─────────────────────────────────────────────────────────┤
│  Infrastructure層（Repositories / External Services）   │
│  - データ永続化の実装                                   │
│  - 外部サービス（決済など）との連携                      │
└─────────────────────────────────────────────────────────┘
```

### 依存関係の方向

```
Presentation → Application → Domain ← Infrastructure
                    ↓
              Domain層が中心
         （他の層はDomainに依存する）
```

**ポイント**: Infrastructure層はDomain層のインターフェースに依存します（依存性逆転の原則）。これにより、テスト時にInMemory実装、本番時にEloquent実装といった切り替えが容易になります。

## ディレクトリ構成

```
app/
├── Domain/                          # ドメイン層（純粋PHP）
│   ├── Event/
│   │   ├── Event.php                # Aggregate Root
│   │   ├── EventId.php              # ValueObject
│   │   ├── EventStatus.php          # Enum
│   │   ├── Capacity.php             # ValueObject
│   │   └── EventRepositoryInterface.php
│   ├── Registration/
│   │   ├── Registration.php         # Entity
│   │   ├── RegistrationId.php       # ValueObject
│   │   └── RegistrationStatus.php   # Enum
│   ├── User/
│   │   ├── UserId.php               # ValueObject
│   │   └── UserName.php             # ValueObject
│   ├── Shared/
│   │   └── Money.php                # ValueObject
│   └── Exception/                   # ドメイン例外
│
├── Application/                     # アプリケーション層
│   ├── UseCase/
│   │   ├── CreateEvent/
│   │   ├── RegisterForEvent/
│   │   └── CancelRegistration/
│   └── Service/
│       └── PaymentServiceInterface.php
│
├── Infrastructure/                  # インフラストラクチャ層
│   ├── Persistence/
│   │   └── InMemory/                # テスト・開発用の実装
│   └── Payment/
│       └── MockPaymentGateway.php
│
└── Presentation/                    # プレゼンテーション層
    ├── Http/Controllers/Api/
    └── Console/Commands/
```

## 主な設計判断とその根拠

### 1. EventをAggregate Rootとして設計

**判断**: EventエンティティがRegistration（申込）を内部で管理する構造を採用

**理由**:
- 「定員を超えて申込できない」「同一ユーザーは1回のみ申込可能」といったビジネスルールは、Eventの文脈でのみ意味を持つ
- これらのルールをEvent内部に集約することで、整合性を常に保証できる
- 外部からRegistrationを直接操作できないため、不整合な状態が発生しない

```php
// Event.php（抜粋）
public function register(UserId $userId, UserName $userName): Registration
{
    $this->ensureCanRegister($userId);  // ビジネスルールをここで強制
    // ...
}
```

### 2. UserはValueObjectのみ（Entityとして定義しない）

**判断**: Userは`UserId`と`UserName`というValueObjectのみを定義し、Userエンティティは作成しない

**理由**:
- 認証・認可はLaravelの既存機能（Laravel User）に委譲
- ドメイン層ではUserIdを識別子として受け取るだけで十分
- UserエンティティをDomain層に作ると、Laravelの認証機能との二重管理が発生し、複雑性が増す

### 3. Repository InterfaceをDomain層に定義

**判断**: `EventRepositoryInterface`をDomain層に定義し、実装は`InMemoryEventRepository`としてInfrastructure層に配置

**理由**:
- 依存性逆転の原則（DIP）を適用し、Domain層が外部技術に依存しない構造を実現
- テスト時はInMemory実装、本番時はEloquent実装と切り替えが容易
- Domain層の単体テストがフレームワーク起動なしで実行可能になる

### 4. ValueObjectによる自己検証

**判断**: `Money`、`Capacity`、`EventId`などをValueObjectとして定義し、生成時に不変条件を検証

**理由**:
- 不正な値が存在できないことをコンパイル時（型）と実行時（バリデーション）の両方で保証
- ビジネスルールが分散せず、ValueObject内に集約される
- プリミティブ型を直接扱う場合に比べ、コードの意図が明確になる

```php
// Money.php（抜粋）
public static function of(int $amount, string $currency = 'JPY'): self
{
    if ($amount < 0) {
        throw new InvalidArgumentException('Money amount cannot be negative');
    }
    // ...
}
```

### 5. UseCaseごとにInput/Output DTOを定義

**判断**: 各UseCaseに専用のInputクラス・Outputクラスを用意

**理由**:
- UseCaseの入出力が明確になり、APIドキュメント代わりになる
- Presentation層の変更（Web → CLI → GraphQL）があっても、UseCase層は影響を受けない
- 単一責任の原則に従い、1UseCase = 1クラスとすることで、変更の影響範囲を限定

## セットアップ手順

### 前提条件

- PHP 8.2以上
- Composer

### インストール

```bash
# リポジトリのクローン
git clone https://github.com/your-username/event-booking-system.git
cd event-booking-system

# 依存パッケージのインストール
composer install

# 環境設定
cp .env.example .env
php artisan key:generate
```

### 動作確認

```bash
# テストの実行（Laravel起動不要）
./vendor/bin/phpunit tests/Unit/Domain --testdox

# 全テストの実行
./vendor/bin/phpunit tests/Unit --testdox

# 開発サーバーの起動
php artisan serve
```

## テスト実行方法

### Domain層の単体テスト

```bash
# Domain層のみ（Laravel起動不要、高速）
./vendor/bin/phpunit tests/Unit/Domain --testdox
```

**特徴**:
- 66テストを約0.01秒で実行
- フレームワークへの依存がないため、純粋なPHPテストとして実行

### UseCase統合テスト

```bash
# Application層（UseCaseテスト）
./vendor/bin/phpunit tests/Unit/Application --testdox
```

### テスト結果サンプル

```
OK (66 tests, 124 assertions)

Capacity
 ✔ Of creates capacity with valid value
 ✔ Of rejects zero capacity
 ✔ Has room returns true when under capacity

Event
 ✔ Register creates registration for published event
 ✔ Register fails when capacity exceeded
 ✔ Register fails when user already registered
 ...
```

## API仕様

### エンドポイント一覧

| メソッド | パス | 説明 |
|----------|------|------|
| POST | `/api/events` | イベント作成 |
| GET | `/api/events` | イベント一覧取得 |
| GET | `/api/events/{id}` | イベント詳細取得 |
| POST | `/api/events/{eventId}/registrations` | 申込 |
| DELETE | `/api/events/{eventId}/registrations/{id}` | キャンセル |

### CLIコマンド

```bash
# イベント作成
php artisan event:create "Laravel勉強会" 1000 10 "2026-04-01"

# 申込
php artisan event:register {eventId} {userId} "山田太郎"

# キャンセル
php artisan event:cancel {eventId} {registrationId}
```

## ライセンス

MIT License

# MarketX — Object-Oriented Class Diagram

This class diagram models the core PHP 8.2+ architecture under `app/`, organized across Core infrastructure, Domain Models, Services, Middleware, Security utilities, and Controllers. All relationships reflect actual composition, aggregation, inheritance, and dependency injection implemented in the codebase.

```mermaid
classDiagram
    %% ==================== CORE ====================
    class App {
        -Router router
        -Request request
        -array config
        +__construct(array config)
        +run() void
        +getRouter() Router
    }

    class Router {
        -array routes
        -array globalMiddleware
        +get(string path, callable|array handler, array middleware) void
        +post(string path, callable|array handler, array middleware) void
        +dispatch(Request request) Response
        -matchRoute(string method, string uri) array|null
    }

    class Request {
        -string method
        -string path
        -array query
        -array post
        -array files
        -array headers
        -string ip
        +capture()$ Request
        +method() string
        +path() string
        +input(string key, mixed default) mixed
        +all() array
        +header(string name) string|null
        +ip() string
        +userAgent() string
    }

    class Response {
        -int statusCode
        -array headers
        -string body
        +__construct(string body, int statusCode, array headers)
        +json(array data, int status)$ Response
        +redirect(string url, int status)$ Response
        +view(string template, array data, string layout)$ Response
        +send() void
    }

    class Database {
        -PDO|null marketplacePdo$
        -PDO|null labPdo$
        +marketplace()$ PDO
        +lab()$ PDO
        +configure(array mainConfig, array labConfig)$ void
        -connect(array config)$ PDO
    }

    class Session {
        +start(array config)$ void
        +get(string key, mixed default)$ mixed
        +set(string key, mixed value)$ void
        +forget(string key)$ void
        +flash(string key, mixed value)$ void
        +getFlash(string key, mixed default)$ mixed
        +regenerate()$ void
        +destroy()$ void
    }

    class Controller {
        #Request request
        #RbacService rbac
        #ForensicsService forensics
        #view(string template, array data, string layout) Response
        #json(array data, int status) Response
        #redirect(string path) Response
        #currentUser() User|null
        #abort(int status, string message) Response
    }

    %% ==================== MIDDLEWARE ====================
    class MiddlewareInterface {
        <<interface>>
        +handle(Request request, callable next) Response
    }

    class SecurityHeadersMiddleware {
        -array config
        +handle(Request request, callable next) Response
    }

    class AuthMiddleware {
        +handle(Request request, callable next) Response
    }

    class RoleMiddleware {
        -array allowedRoles
        +__construct(array allowedRoles)
        +handle(Request request, callable next) Response
    }

    class CsrfMiddleware {
        +handle(Request request, callable next) Response
    }

    class EnvironmentMiddleware {
        +handle(Request request, callable next) Response
    }

    class AuditMiddleware {
        -InputDetector detector
        -ForensicsService forensics
        +handle(Request request, callable next) Response
    }

    MiddlewareInterface <|.. SecurityHeadersMiddleware
    MiddlewareInterface <|.. AuthMiddleware
    MiddlewareInterface <|.. RoleMiddleware
    MiddlewareInterface <|.. CsrfMiddleware
    MiddlewareInterface <|.. EnvironmentMiddleware
    MiddlewareInterface <|.. AuditMiddleware

    %% ==================== DOMAIN MODELS ====================
    class User {
        +int id
        +string name
        +string email
        +string status
        +bool emailVerified
        +string|null avatarPath
        +array roles
        +array permissions
        +hasRole(string roleSlug) bool
        +hasPermission(string permSlug) bool
        +isActive() bool
    }

    class SellerProfile {
        +int id
        +int userId
        +string storeName
        +string storeSlug
        +string approvalStatus
        +string description
        +float commissionRate
        +bool isApproved() bool
    }

    class Product {
        +int id
        +int sellerId
        +int categoryId
        +string name
        +string slug
        +float price
        +float|null discountPrice
        +int quantity
        +string status
        +bool isFeatured
        +effectivePrice() float
        +inStock(int qty) bool
    }

    class Cart {
        +int id
        +int|null userId
        +array items
        +subtotal() float
        +itemCount() int
    }

    class Order {
        +int id
        +string orderReference
        +int buyerId
        +string status
        +string paymentStatus
        +float subtotal
        +float discountAmount
        +float totalAmount
        +array items
        +canCancel() bool
    }

    class OrderItem {
        +int id
        +int orderId
        +int productId
        +int sellerId
        +int quantity
        +float unitPrice
        +float lineTotal
    }

    class LoyaltyAccount {
        +int id
        +int userId
        +int pointsBalance
        +int lifetimePoints
        +string tier
    }

    class SecurityEvent {
        +int id
        +int|null userId
        +string eventType
        +string severity
        +string description
        +string sourceIp
        +string requestPath
        +string investigationStatus
        +string createdAt
    }

    class SecurityIncident {
        +int id
        +string incidentCode
        +string title
        +string severity
        +string status
        +int openedBy
        +array evidenceEvents
        +array notes
    }

    User "1" o-- "0..1" SellerProfile : owns
    User "1" o-- "0..1" LoyaltyAccount : maintains
    SellerProfile "1" *-- "0..*" Product : sells
    Cart "1" *-- "0..*" Product : references
    Order "1" *-- "1..*" OrderItem : contains
    OrderItem "*" --> "1" Product : snapshots
    SecurityIncident "1" o-- "0..*" SecurityEvent : correlates

    %% ==================== SERVICES ====================
    class AuthService {
        -PDO db
        -ForensicsService forensics
        +register(array data) array
        +attemptLogin(string email, string password, Request req) array
        +logout(int userId, Request req) void
        +createPasswordReset(string email) string|null
        +resetPassword(string token, string newPassword) bool
    }

    class RbacService {
        -PDO db
        +getUserWithRoles(int userId) User|null
        +userHasRole(int userId, string role) bool
        +userHasPermission(int userId, string permission) bool
        +assignRole(int userId, string roleSlug) void
    }

    class ProductService {
        -PDO db
        -UploadService uploader
        -ForensicsService forensics
        +search(array filters, int page, int perPage) array
        +findBySlug(string slug) array|null
        +create(int sellerId, array data, array files) int
        +update(int productId, int sellerId, array data) bool
        +delete(int productId, int actorId) bool
    }

    class CartService {
        -PDO db
        +getCart(int|null userId, string sessionToken) array
        +addItem(int|null userId, string sessionToken, int productId, int qty) array
        +updateQuantity(int itemId, int qty, int|null userId, string sessionToken) array
        +removeItem(int itemId, int|null userId, string sessionToken) void
        +mergeGuestCart(string sessionToken, int userId) void
    }

    class OrderService {
        -PDO db
        -LoyaltyService loyalty
        -NotificationService notifications
        -ForensicsService forensics
        +placeOrder(int buyerId, array checkoutData) array
        +updateStatus(int orderId, string newStatus, int actorId, string note) bool
        +cancelByBuyer(int orderId, int buyerId) bool
        +getBuyerOrders(int buyerId) array
        +getSellerOrders(int sellerId) array
    }

    class LoyaltyService {
        -PDO db
        +ensureAccountAndCode(int userId) array
        +applyReferralOnRegister(int newUserId, string code) bool
        +awardPoints(int userId, int points, string reason, string refType, int refId) void
        +redeemReward(int userId, int rewardId) array
    }

    class MessagingService {
        -PDO db
        -NotificationService notifications
        +startOrGetConversation(int userA, int userB, int|null productId, string subject) int
        +sendMessage(int conversationId, int senderId, string body) int
        +getInbox(int userId) array
        +getMessages(int conversationId, int userId) array
    }

    class NotificationService {
        -PDO db
        +notify(int userId, string type, string title, string message, string|null link) void
        +unreadCount(int userId) int
        +markAllRead(int userId) void
    }

    class AnalyticsService {
        -PDO db
        +platformSummary() array
        +sellerSummary(int sellerId) array
        +buyerSummary(int buyerId) array
        +revenueTimeseries(int days) array
    }

    class SecurityLabService {
        -PDO labDb
        -PDO mainDb
        -ForensicsService forensics
        +getExercises(int userId) array
        +runSqliDemo(string mode, string action, array input) array
        +runXssDemo(string mode, string type, array input) array
        +runCsrfDemo(string mode, array input) array
        +runIdorDemo(string mode, int requestedId, int actorLabUserId) array
        +runAuthSessionDemo(string mode, string scenario, array input) array
        +runUploadDemo(string mode, array file) array
        +runAdvancedDemo(string mode, string topic, array input) array
        +markCompleted(int userId, string slug, string notes) void
    }

    class ForensicsService {
        -PDO db
        +recordEvent(string type, string severity, string desc, array context) int
        +recordAudit(int|null userId, string action, string entity, int|null entityId, array meta) void
        +searchEvents(array filters, int page, int perPage) array
        +createIncident(array data, int adminId) int
        +attachEvidence(int incidentId, int eventId, string summary, int adminId) void
        +addNote(int incidentId, int adminId, string note) void
        +exportIncidentEvidence(int incidentId, string format, int adminId) array
        +verifyExportHash(int exportId) array
    }

    class BackupService {
        -PDO db
        -ForensicsService forensics
        +createSqlSnapshot(int superAdminId) array
        +listBackups() array
    }

    %% ==================== CONTROLLERS ====================
    class PublicController
    class MarketplaceController
    class AuthController
    class BuyerController
    class SellerController
    class AdminController
    class SuperAdminController
    class SecurityLabController
    class ForensicsController

    Controller <|-- PublicController
    Controller <|-- MarketplaceController
    Controller <|-- AuthController
    Controller <|-- BuyerController
    Controller <|-- SellerController
    Controller <|-- AdminController
    Controller <|-- SuperAdminController
    Controller <|-- SecurityLabController
    Controller <|-- ForensicsController

    AuthController --> AuthService
    MarketplaceController --> ProductService
    MarketplaceController --> CartService
    BuyerController --> OrderService
    BuyerController --> LoyaltyService
    BuyerController --> MessagingService
    SellerController --> ProductService
    SellerController --> OrderService
    SellerController --> AnalyticsService
    AdminController --> AnalyticsService
    AdminController --> ForensicsService
    SuperAdminController --> BackupService
    SuperAdminController --> RbacService
    SecurityLabController --> SecurityLabService
    ForensicsController --> ForensicsService

    AuthService --> Database
    ProductService --> Database
    OrderService --> Database
    OrderService --> LoyaltyService
    OrderService --> NotificationService
    SecurityLabService --> Database
    ForensicsService --> Database
```


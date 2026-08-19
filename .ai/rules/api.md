---
paths:
  - 'app/Http/Controllers/Api/**'
---

# Api

## Auth is the API module template
API baru meniru Auth: Controller tipis, FormRequest, AuthService, UserRepositoryInterface, UserResource, envelope ApiResponse. Jangan query Eloquent di controller. Jangan tiru Filament Shop/Blog/HR.

## Copy Auth module for new API endpoints
New API modules must follow Auth: thin V1 controller, FormRequest, Service, repository interface bound in RepositoryServiceProvider, API Resource, ApiResponse envelope. Do not query Eloquent in controllers or copy Filament Shop/Blog/HR.

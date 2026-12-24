# Project conventions
Read IMPLEMENTATION_PROGRESS.md first. Preserve phase gates and record evidence in TESTING.md. Use PHP 8.3 syntax, Laravel Pint and scoped business models. Never accept request identity or membership attributes. Deny by default and test two tenants for each resource. Avoid mass query writes that bypass model events. Keep secrets and customer data out of fixtures and artifacts. Use integer minor units or exact decimal arithmetic. Build Vite assets before running feature tests.

Use App\Services\CompressedImages for all future raster uploads. Never persist original image bytes or accept a client-supplied storage path. Add tenant, file validation and cleanup tests for new upload surfaces.

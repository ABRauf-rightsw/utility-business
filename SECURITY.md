# Current security boundary
Laravel web middleware supplies encrypted cookies, CSRF checks and sessions. Password hashes use Laravel's hashed cast. Login, registration and recovery share an IP throttle. Email verification links are signed. The platform:create command trusts the console operator and marks the new administrator verified.
Business identity is resolved per request. Reviewers see registration information and can change access. Only super administrators may edit public copy. Body content renders escaped. The web header middleware restricts scripts to self on compiled builds. Inline styles remain allowed for visualization. Do not deploy a Vite hot file.
Local log mail contains bearer links. Restrict logs and use SMTP in staging. Before launch add MFA, explicit revocation, account-aware throttling, broader audit coverage, sensitive-field encryption, retention controls and a security review. Product photos and logos use private tenant paths. Access requires a current workspace membership, and product images require the owner policy. Public blog cover delivery requires publication or a platform owner. No public API is enabled.


## Local market mode
LOCAL_MARKET_FIXTURES=true restricts HTTP requests to local hosts and loopback peers. Never expose this server through a tunnel, public proxy or public host. Shared demo passwords only apply to synthetic owners in this isolated local database. Deploy a separate empty production database and key. The regular registration password rules remain unchanged.

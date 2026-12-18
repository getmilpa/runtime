# Changelog

## [0.3.1](https://github.com/getmilpa/runtime/compare/v0.19.1...v0.3.1) (2026-12-18)


### ⚠ BREAKING CHANGES

* the constraint on `milpa/command` moves from `^0.1 || ^0.2` to `^0.3`, so this package can no longer be installed alongside command 0.1 or 0.2.
* se eliminan Milpa\Runtime\Events\CapabilityResolvedEvent, KernelBootedEvent, PluginBootedEvent y PluginBootingEvent —usa las de Milpa\Events, que son las que el kernel emite de verdad— y Milpa\Runtime\Http\Router, reemplazada por Milpa\Http\Routing\Router.
* the middleware pipeline runs — Route middleware dispatches through the container resolver
* Kernel boots in the report's loadOrder — ArchitectureBlockedException carries the ResolutionReport

### Features

* a plugin declares the backing services it needs — StackProviderInterface, ServiceDeclaration, PortMapping, EnvVar (greenhouse decisions/0201) ([#34](https://github.com/getmilpa/runtime/issues/34)) ([73a69e7](https://github.com/getmilpa/runtime/commit/73a69e7a9f2e33d1894972791dc1be986e9b3d04))
* a streaming response primitive — CallbackStream + ResponseEmitter (evidence/0472) ([#30](https://github.com/getmilpa/runtime/issues/30)) ([dceec10](https://github.com/getmilpa/runtime/commit/dceec101d325cdc53d4b1f4f31c3b12fcf988649))
* an unhandled throwable becomes a rendered response, and its message stays here ([#39](https://github.com/getmilpa/runtime/issues/39)) ([15afed7](https://github.com/getmilpa/runtime/commit/15afed798a4d8f0e02801211989c953a0a263ad6))
* CommandProviderInterface — plugins declare their own commands ([03fd82f](https://github.com/getmilpa/runtime/commit/03fd82fc47cb92421cd030a0a00505ca8421cc2d))
* discover CommandProvider operations; CommandDefinition is now an Operation ([f867396](https://github.com/getmilpa/runtime/commit/f867396ffb10ff96c8a2dbb1e3cff905611738c1))
* Kernel boots in the report's loadOrder — ArchitectureBlockedException carries the ResolutionReport ([478edd4](https://github.com/getmilpa/runtime/commit/478edd4efa036255ab03aa59e563cf7ddc6e7680))
* Kernel boots through the ArchitectureResolver — learnable boot failures ([2bc5ac2](https://github.com/getmilpa/runtime/commit/2bc5ac220770e25e58ce14e9541c7766ec18f8bb))
* la costura de estrategias de boot — el Kernel delega la fase de plugins ([2264006](https://github.com/getmilpa/runtime/commit/2264006af4ee9d28c98bef9f8af56313635ba3cf))
* milpa/runtime initial public release ([4d9dd0d](https://github.com/getmilpa/runtime/commit/4d9dd0df5e85cf4a53ac322e4a40ffe1431ad128))
* PluginsManagerBootStrategy collects the commands booted plugins declare ([952fa36](https://github.com/getmilpa/runtime/commit/952fa36f30bf79920272abf9201a5b7d5589dfd0))
* quitar los duplicados muertos de eventos y router ([fc28c97](https://github.com/getmilpa/runtime/commit/fc28c97ddeefee768e1e6298f43d59b0d70fcf27))
* require milpa/command ^0.3 (and milpa/plugin ^0.4 in dev) ([9d9126d](https://github.com/getmilpa/runtime/commit/9d9126da9d631765d9bc9bbc84603948b844e04f))
* **runtime:** dispatch configured PSR-15 middleware on routes ([#65](https://github.com/getmilpa/runtime/issues/65)) ([696de16](https://github.com/getmilpa/runtime/commit/696de162299a84349ec5236d2d75148dd63a9cf0))
* **runtime:** wire EventSubscriberInterface boot, pre-boot AppRoot, and opt-in global HTTP middleware ([#61](https://github.com/getmilpa/runtime/issues/61)) ([409d49e](https://github.com/getmilpa/runtime/commit/409d49e7a2581e014ba6e8a1dbc99d2eaaf6d915))
* **stack:** a declaration names what its service answers, and a squatter reads as occupied ([#51](https://github.com/getmilpa/runtime/issues/51)) ([29f3af5](https://github.com/getmilpa/runtime/commit/29f3af59bec6c087f4ac447f53e09fac8a5baa75))
* **stack:** the reader of declared services lives next to the contract, because it has two consumers now ([#47](https://github.com/getmilpa/runtime/issues/47)) ([401ceba](https://github.com/getmilpa/runtime/commit/401ceba627188b5af83cde749cd0a78f5389601a))
* the kernel declares every event it dispatches to the dispatcher ([#43](https://github.com/getmilpa/runtime/issues/43)) ([22524b1](https://github.com/getmilpa/runtime/commit/22524b15fd3ca70417196c92bb9a7811571c3640))
* the kernel wires reverse routing, so an app can name its own URLs ([#41](https://github.com/getmilpa/runtime/issues/41)) ([4525b91](https://github.com/getmilpa/runtime/commit/4525b9141b0986fb6389b87f02ca2f578c30c1c6))
* the log a 500 page names can exist — the kernel hands back its logger, and there is a destination ([#49](https://github.com/getmilpa/runtime/issues/49)) ([0e72db9](https://github.com/getmilpa/runtime/commit/0e72db9bdc7be29879db493fb4b2193bdf1a1e93))
* the manifest names this package's event holder so a host reads it without booting ([#45](https://github.com/getmilpa/runtime/issues/45)) ([5388e4c](https://github.com/getmilpa/runtime/commit/5388e4c7ccf2d9cd7f24d8c3e02f969e302d5060))
* the middleware pipeline runs — Route middleware dispatches through the container resolver ([0d6e513](https://github.com/getmilpa/runtime/commit/0d6e5133c619fb6f9fdf0152a9983bc108da7fa4))


### Bug Fixes

* a secret env var never carries a literal value — the contract refuses the lying declaration (decisions/0201 review) ([#36](https://github.com/getmilpa/runtime/issues/36)) ([4b1842b](https://github.com/getmilpa/runtime/commit/4b1842b0cc5a15634e1dd5377201fb38e003829e))
* add a summary line to CommandDefinition's docblock ([8055453](https://github.com/getmilpa/runtime/commit/805545333667c1681ad4ee37d1e4bcfd864c2478))
* **deps:** accept milpa/command ^0.2 alongside ^0.1 ([6eb9d52](https://github.com/getmilpa/runtime/commit/6eb9d52e36dd229f65c016238ffb801fa1b39366))
* **deps:** admite milpa/resolver ^0.6 ([5b774b6](https://github.com/getmilpa/runtime/commit/5b774b660939b1aab868056e3fe94557de9d406f))
* **deps:** el pin de milpa/command deja de ser una jaula de un minor ([228e710](https://github.com/getmilpa/runtime/commit/228e71087bf36bbf5fcf041b89887c26ba715613))
* **deps:** el pin de milpa/core acepta la linea 0.7 ([1a992e6](https://github.com/getmilpa/runtime/commit/1a992e6fb39d67a920910dbef18b34390e30a002))
* **deps:** el rango de milpa/command admite 0.6 ([bee1881](https://github.com/getmilpa/runtime/commit/bee1881d3e42ae500128ff9002bff8e1f241f97c))
* **deps:** reach milpa/command ^0.7, where the ceiling grew a fifth dimension ([357035e](https://github.com/getmilpa/runtime/commit/357035e725a4a5561a3792f3bd15038c7cc8a408))
* receive milpa/core 0.6 and milpa/resolver 0.4 — pin bumps ([360310a](https://github.com/getmilpa/runtime/commit/360310ae56ba87efd204424381030b65863b43e0))
* require milpa/plugin ^0.6 ([347b255](https://github.com/getmilpa/runtime/commit/347b2557a38bcc81abb81d6ce198a64f1873f09e))
* rich requires records parse at the Kernel seam — no raw TypeError ([fe4979f](https://github.com/getmilpa/runtime/commit/fe4979f68b92515ab947d56c18fe937d6eccdb66))
* **runtime:** delegate RootResolver to milpa/core single implementation ([#63](https://github.com/getmilpa/runtime/issues/63)) ([3e7ba68](https://github.com/getmilpa/runtime/commit/3e7ba6861a5896d2ca718a96dc869ee968a9a947))
* **runtime:** register a default clock before plugins boot ([#67](https://github.com/getmilpa/runtime/issues/67)) ([2f6c53b](https://github.com/getmilpa/runtime/commit/2f6c53b49f8f1472a54cc795b5f1a79a5a80abc4))
* the emitter defeats output buffering so a CallbackStream actually streams (evidence/0473) ([#32](https://github.com/getmilpa/runtime/issues/32)) ([7adf987](https://github.com/getmilpa/runtime/commit/7adf9871fbcd1d108c0da836898432b340af5ae5))
* widen milpa/command and milpa/plugin pins to accept the 0.5/0.8 minors ([3088f2c](https://github.com/getmilpa/runtime/commit/3088f2c66a397088af039969245f4bf44ec59062))


### Miscellaneous Chores

* release 0.1.0 ([16c7a23](https://github.com/getmilpa/runtime/commit/16c7a2309f72a686742523e622988627aa1b2995))
* release 0.1.1 ([c46494e](https://github.com/getmilpa/runtime/commit/c46494e0aaddffd4d091c8af0ee95d9e2e6b7f06))
* release 0.2.0 ([117f776](https://github.com/getmilpa/runtime/commit/117f776626419b466073396778db7c7f84e74a7e))
* release 0.3.0 ([6f17b7f](https://github.com/getmilpa/runtime/commit/6f17b7fa71206ec0ceb1bfc1382e76f18eef3cae))

## [0.19.1](https://github.com/getmilpa/runtime/compare/v0.19.0...v0.19.1) (2026-12-18)

### Bug Fixes

* `Kernel::boot()` now provides a shared `Milpa\Interfaces\Clock` before plugins start. Applications can pass a `clock` in the boot configuration. A clock already registered in the container takes precedence, and `SystemClock` is the default.

## [0.19.0](https://github.com/getmilpa/runtime/compare/v0.18.1...v0.19.0) (2026-12-17)

### Features

* Route middleware now accepts configured PSR-15 instances alongside class names. Global and per-route middleware share the same ordered resolution. Empty middleware lists still dispatch directly.
* Require `milpa/http >=0.6 <1.0`. The kernel, container and route provider contracts remain unchanged.


## [0.18.1](https://github.com/getmilpa/runtime/compare/v0.18.0...v0.18.1) (2026-12-16)


### Bug Fixes

* **runtime:** delegate RootResolver to milpa/core single implementation ([#63](https://github.com/getmilpa/runtime/issues/63)) ([3e7ba68](https://github.com/getmilpa/runtime/commit/3e7ba6861a5896d2ca718a96dc869ee968a9a947))

## [0.18.0](https://github.com/getmilpa/runtime/compare/v0.17.0...v0.18.0) (2026-12-15)


### Features

* **runtime:** wire EventSubscriberInterface boot, pre-boot AppRoot, and opt-in global HTTP middleware ([#61](https://github.com/getmilpa/runtime/issues/61)) ([409d49e](https://github.com/getmilpa/runtime/commit/409d49e7a2581e014ba6e8a1dbc99d2eaaf6d915))

## [0.17.0](https://github.com/getmilpa/runtime/compare/v0.16.0...v0.17.0) (2026-09-28)


### Features

* **stack:** a declaration names what its service answers, and a squatter reads as occupied ([#51](https://github.com/getmilpa/runtime/issues/51)) ([29f3af5](https://github.com/getmilpa/runtime/commit/29f3af59bec6c087f4ac447f53e09fac8a5baa75))

## [0.16.0](https://github.com/getmilpa/runtime/compare/v0.15.0...v0.16.0) (2026-09-10)


### Features

* the log a 500 page names can exist — the kernel hands back its logger, and there is a destination ([#49](https://github.com/getmilpa/runtime/issues/49)) ([0e72db9](https://github.com/getmilpa/runtime/commit/0e72db9bdc7be29879db493fb4b2193bdf1a1e93))

## [0.15.0](https://github.com/getmilpa/runtime/compare/v0.14.0...v0.15.0) (2026-09-10)


### Features

* **stack:** the reader of declared services lives next to the contract, because it has two consumers now ([#47](https://github.com/getmilpa/runtime/issues/47)) ([401ceba](https://github.com/getmilpa/runtime/commit/401ceba627188b5af83cde749cd0a78f5389601a))

## [0.14.0](https://github.com/getmilpa/runtime/compare/v0.13.0...v0.14.0) (2026-09-08)


### Features

* the manifest names this package's event holder so a host reads it without booting ([#45](https://github.com/getmilpa/runtime/issues/45)) ([5388e4c](https://github.com/getmilpa/runtime/commit/5388e4c7ccf2d9cd7f24d8c3e02f969e302d5060))

## [0.13.0](https://github.com/getmilpa/runtime/compare/v0.12.0...v0.13.0) (2026-09-08)


### Features

* the kernel declares every event it dispatches to the dispatcher ([#43](https://github.com/getmilpa/runtime/issues/43)) ([22524b1](https://github.com/getmilpa/runtime/commit/22524b15fd3ca70417196c92bb9a7811571c3640))

## [0.12.0](https://github.com/getmilpa/runtime/compare/v0.11.0...v0.12.0) (2026-09-07)


### Features

* the kernel wires reverse routing, so an app can name its own URLs ([#41](https://github.com/getmilpa/runtime/issues/41)) ([4525b91](https://github.com/getmilpa/runtime/commit/4525b9141b0986fb6389b87f02ca2f578c30c1c6))

## [0.11.0](https://github.com/getmilpa/runtime/compare/v0.10.1...v0.11.0) (2026-09-07)


### Features

* an unhandled throwable becomes a rendered response, and its message stays here ([#39](https://github.com/getmilpa/runtime/issues/39)) ([15afed7](https://github.com/getmilpa/runtime/commit/15afed798a4d8f0e02801211989c953a0a263ad6))

## [0.10.1](https://github.com/getmilpa/runtime/compare/v0.10.0...v0.10.1) (2026-09-04)


### Bug Fixes

* a secret env var never carries a literal value — the contract refuses the lying declaration (decisions/0201 review) ([#36](https://github.com/getmilpa/runtime/issues/36)) ([4b1842b](https://github.com/getmilpa/runtime/commit/4b1842b0cc5a15634e1dd5377201fb38e003829e))

## [0.10.0](https://github.com/getmilpa/runtime/compare/v0.9.1...v0.10.0) (2026-09-04)


### Features

* a plugin declares the backing services it needs — StackProviderInterface, ServiceDeclaration, PortMapping, EnvVar (greenhouse decisions/0201) ([#34](https://github.com/getmilpa/runtime/issues/34)) ([73a69e7](https://github.com/getmilpa/runtime/commit/73a69e7a9f2e33d1894972791dc1be986e9b3d04))

## [0.9.1](https://github.com/getmilpa/runtime/compare/v0.9.0...v0.9.1) (2026-09-03)


### Bug Fixes

* the emitter defeats output buffering so a CallbackStream actually streams (evidence/0473) ([#32](https://github.com/getmilpa/runtime/issues/32)) ([7adf987](https://github.com/getmilpa/runtime/commit/7adf9871fbcd1d108c0da836898432b340af5ae5))

## [0.9.0](https://github.com/getmilpa/runtime/compare/v0.8.2...v0.9.0) (2026-09-03)


### Features

* a streaming response primitive — CallbackStream + ResponseEmitter (evidence/0472) ([#30](https://github.com/getmilpa/runtime/issues/30)) ([dceec10](https://github.com/getmilpa/runtime/commit/dceec101d325cdc53d4b1f4f31c3b12fcf988649))

## [0.7.8](https://github.com/getmilpa/runtime/releases/tag/v0.7.8) (2026-08-12)

Accepts `milpa/command ^0.8`, which ships the descent field — an argument that lowers an operation's ceiling, with its reason carried in the declaration.

Widening only: no behaviour changes here. Capping the atom at `^0.7` is what stopped anything downstream from resolving a version that uses it; greenhouse `evidence/0151` measured eight packages holding that cap.

## [0.7.7](https://github.com/getmilpa/runtime/compare/v0.7.6...v0.7.7) (2026-08-09)


### Bug Fixes

* **deps:** reach milpa/command ^0.7, where the ceiling grew a fifth dimension ([357035e](https://github.com/getmilpa/runtime/commit/357035e725a4a5561a3792f3bd15038c7cc8a408))

## [0.7.6](https://github.com/getmilpa/runtime/compare/v0.7.5...v0.7.6) (2026-08-05)


### Bug Fixes

* **deps:** el rango de milpa/command admite 0.6 ([bee1881](https://github.com/getmilpa/runtime/commit/bee1881d3e42ae500128ff9002bff8e1f241f97c))

## [0.7.5](https://github.com/getmilpa/runtime/compare/v0.7.4...v0.7.5) (2026-08-04)


### Bug Fixes

* **deps:** admite milpa/resolver ^0.6 ([5b774b6](https://github.com/getmilpa/runtime/commit/5b774b660939b1aab868056e3fe94557de9d406f))

## [0.7.4](https://github.com/getmilpa/runtime/compare/v0.7.3...v0.7.4) (2026-08-02)


### Bug Fixes

* widen milpa/command and milpa/plugin pins to accept the 0.5/0.8 minors ([3088f2c](https://github.com/getmilpa/runtime/commit/3088f2c66a397088af039969245f4bf44ec59062))

## [0.7.3](https://github.com/getmilpa/runtime/compare/v0.7.2...v0.7.3) (2026-08-01)


### Bug Fixes

* **deps:** el pin de milpa/command deja de ser una jaula de un minor ([228e710](https://github.com/getmilpa/runtime/commit/228e71087bf36bbf5fcf041b89887c26ba715613))

## [0.7.2](https://github.com/getmilpa/runtime/compare/v0.7.1...v0.7.2) (2026-08-01)


### Bug Fixes

* **deps:** el pin de milpa/core acepta la linea 0.7 ([1a992e6](https://github.com/getmilpa/runtime/commit/1a992e6fb39d67a920910dbef18b34390e30a002))

## [0.7.1](https://github.com/getmilpa/runtime/compare/v0.7.0...v0.7.1) (2026-07-31)


### Bug Fixes

* require milpa/plugin ^0.6 ([347b255](https://github.com/getmilpa/runtime/commit/347b2557a38bcc81abb81d6ce198a64f1873f09e))

## [0.7.0](https://github.com/getmilpa/runtime/compare/v0.6.0...v0.7.0) (2026-07-31)


### Features

* PluginsManagerBootStrategy collects the commands booted plugins declare ([952fa36](https://github.com/getmilpa/runtime/commit/952fa36f30bf79920272abf9201a5b7d5589dfd0))

## [0.6.0](https://github.com/getmilpa/runtime/compare/v0.5.1...v0.6.0) (2026-07-30)


### ⚠ BREAKING CHANGES

* the constraint on `milpa/command` moves from `^0.1 || ^0.2` to `^0.3`, so this package can no longer be installed alongside command 0.1 or 0.2.
* se eliminan Milpa\Runtime\Events\CapabilityResolvedEvent, KernelBootedEvent, PluginBootedEvent y PluginBootingEvent —usa las de Milpa\Events, que son las que el kernel emite de verdad— y Milpa\Runtime\Http\Router, reemplazada por Milpa\Http\Routing\Router.

### Features

* la costura de estrategias de boot — el Kernel delega la fase de plugins ([2264006](https://github.com/getmilpa/runtime/commit/2264006af4ee9d28c98bef9f8af56313635ba3cf))
* quitar los duplicados muertos de eventos y router ([fc28c97](https://github.com/getmilpa/runtime/commit/fc28c97ddeefee768e1e6298f43d59b0d70fcf27))
* require milpa/command ^0.3 (and milpa/plugin ^0.4 in dev) ([9d9126d](https://github.com/getmilpa/runtime/commit/9d9126da9d631765d9bc9bbc84603948b844e04f))

## [0.5.1](https://github.com/getmilpa/runtime/compare/v0.5.0...v0.5.1) (2026-07-26)


### Bug Fixes

* **deps:** accept milpa/command ^0.2 alongside ^0.1 ([6eb9d52](https://github.com/getmilpa/runtime/commit/6eb9d52e36dd229f65c016238ffb801fa1b39366))

## [0.5.0](https://github.com/getmilpa/runtime/compare/v0.4.2...v0.5.0) (2026-07-14)


### ⚠ BREAKING CHANGES

* the middleware pipeline runs — Route middleware dispatches through the container resolver

### Features

* the middleware pipeline runs — Route middleware dispatches through the container resolver ([0d6e513](https://github.com/getmilpa/runtime/commit/0d6e5133c619fb6f9fdf0152a9983bc108da7fa4))

## [0.4.2](https://github.com/getmilpa/runtime/compare/v0.4.1...v0.4.2) (2026-07-13)


### Bug Fixes

* rich requires records parse at the Kernel seam — no raw TypeError ([fe4979f](https://github.com/getmilpa/runtime/commit/fe4979f68b92515ab947d56c18fe937d6eccdb66))

## [0.4.1](https://github.com/getmilpa/runtime/compare/v0.4.0...v0.4.1) (2026-07-12)


### Bug Fixes

* receive milpa/core 0.6 and milpa/resolver 0.4 — pin bumps ([360310a](https://github.com/getmilpa/runtime/commit/360310ae56ba87efd204424381030b65863b43e0))

## [0.4.0](https://github.com/getmilpa/runtime/compare/v0.3.1...v0.4.0) (2026-07-12)


### ⚠ BREAKING CHANGES

* Kernel boots in the report's loadOrder — ArchitectureBlockedException carries the ResolutionReport

### Features

* Kernel boots in the report's loadOrder — ArchitectureBlockedException carries the ResolutionReport ([478edd4](https://github.com/getmilpa/runtime/commit/478edd4efa036255ab03aa59e563cf7ddc6e7680))

## [0.3.1](https://github.com/getmilpa/runtime/compare/v0.3.0...v0.3.1) (2026-07-12)


### Features

* Kernel boots through the ArchitectureResolver — learnable boot failures ([2bc5ac2](https://github.com/getmilpa/runtime/commit/2bc5ac220770e25e58ce14e9541c7766ec18f8bb))

## [0.3.0](https://github.com/getmilpa/runtime/compare/v0.2.0...v0.3.0) (2026-07-10)


### Features

* discover CommandProvider operations; CommandDefinition is now an Operation ([f867396](https://github.com/getmilpa/runtime/commit/f867396ffb10ff96c8a2dbb1e3cff905611738c1))


### Bug Fixes

* add a summary line to CommandDefinition's docblock ([8055453](https://github.com/getmilpa/runtime/commit/805545333667c1681ad4ee37d1e4bcfd864c2478))


### Miscellaneous Chores

* release 0.3.0 ([6f17b7f](https://github.com/getmilpa/runtime/commit/6f17b7fa71206ec0ceb1bfc1382e76f18eef3cae))

## [0.2.0](https://github.com/getmilpa/runtime/compare/v0.1.1...v0.2.0) (2026-07-09)


### Features

* CommandProviderInterface — plugins declare their own commands ([03fd82f](https://github.com/getmilpa/runtime/commit/03fd82fc47cb92421cd030a0a00505ca8421cc2d))


### Miscellaneous Chores

* release 0.2.0 ([117f776](https://github.com/getmilpa/runtime/commit/117f776626419b466073396778db7c7f84e74a7e))

## [0.1.1](https://github.com/getmilpa/runtime/compare/v0.1.0...v0.1.1) (2026-07-09)


### Miscellaneous Chores

* release 0.1.1 ([c46494e](https://github.com/getmilpa/runtime/commit/c46494e0aaddffd4d091c8af0ee95d9e2e6b7f06))

## 0.1.0 (2026-07-08)


### Features

* milpa/runtime initial public release ([4d9dd0d](https://github.com/getmilpa/runtime/commit/4d9dd0df5e85cf4a53ac322e4a40ffe1431ad128))


### Miscellaneous Chores

* release 0.1.0 ([16c7a23](https://github.com/getmilpa/runtime/commit/16c7a2309f72a686742523e622988627aa1b2995))

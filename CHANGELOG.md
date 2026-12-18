## [4.6.3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.6.2...v4.6.3) (2026-12-18)

### :bug: Fixes

* **security:** bind the MCP endpoint to the shop's host names ([fa3a2af](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/fa3a2af01f867234b49657abde793cde8e6f09a6))

### :zap: Refactor

* split the allowed host list without a short ternary ([6f4d612](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6f4d61273632264d80b366b6f5de6e4c66d02dcd))

### :white_check_mark: Tests

* cover the host list parsing and the 421 response ([20cb426](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/20cb426b0aedb9cfadd32c23ffc0422467a22936))

## [4.6.2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.6.1...v4.6.2) (2026-12-18)

### :bug: Fixes

* **deps:** require sylius/mcp-server-plugin ^0.4.0 (CVE-2026-151211) ([6628bc9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6628bc95ae33baf3634ee766f136f310d93e07c1))

### :white_check_mark: Tests

* serve the shop API through MockHttpClient ([3094953](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/30949530260279a0ea0f59b923bb9234b3b59e7a))

### :repeat: Continuous Integrations

* GitHub token for the mirror from OpenBao ([e41209c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e41209c07087b0a513ce0c5312372f92437d0685))

### :repeat: Chores

* **license:** re-check the sylius/mcp-server-plugin exception for v0.4.0 ([14b3380](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/14b3380c09d7f9e73bfd60457ec72deb3932f39d))

## [4.6.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.6.0...v4.6.1) (2026-12-10)

### :bug: Fixes

* **deps:** update dependency sylius/resource-bundle to ^1.14.3 ([34dc44c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/34dc44c784ec056c7f34cb0e8008d20197df04dd))

## [4.6.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.5.0...v4.6.0) (2026-12-08)

### :sparkles: Features

* **server-card:** serve the SEP-2127 server card at <transport>/server-card ([29cc855](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/29cc8553fab3e2973389af17a2440dd4ce837c1c))

## [4.5.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.4.1...v4.5.0) (2026-12-08)

### :sparkles: Features

* **security:** answer a missing token scope with 403 insufficient_scope ([d11201c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d11201ce3591f33e674523ab5bae21cd434daeb0))

### :white_check_mark: Tests

* pin the upload page markup, write controls and product preview ([9bfb953](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9bfb9539081a70866b332dbf34506431498f0643))
* pin the confirm-token binding, caller parsing and upload refusals ([a02ad04](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a02ad041933bc1eaccdb03aaaa51e8813544fba6))

## [4.4.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.4.0...v4.4.1) (2026-12-07)

### :bug: Fixes

* **deps:** update dependency async-aws/core to ^1.30.0 ([427f555](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/427f555f9adf36b3bd47c3a38bc578bda4476e3a))

## [4.4.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.3.0...v4.4.0) (2026-12-07)

### :sparkles: Features

* **uploads:** sign upload URLs with the tenant's signer role ([20af9b8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/20af9b8d9031321715e6a0a98f0774e90c1db8ed))

## [4.3.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.2.0...v4.3.0) (2026-12-07)

### :sparkles: Features

* **uploads:** product images follow the live-edit rule of update_product ([47db1a8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/47db1a85278406497779dae094ad2de1d4511eb4))
* **uploads:** file uploads via koh/mcp-upload (Path B) ([781e2d0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/781e2d0fd11b882bb1945d2ebbfca8276869107b))

## [4.2.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.6...v4.2.0) (2026-12-06)

### :sparkles: Features

* **security:** carry portal token exchange facts and publish preview modes ([99f7865](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/99f786521c27fd71ccc3dbde6bce8c4e8d598b1a))

## [4.1.6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.5...v4.1.6) (2026-12-05)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.4.0 ([70f143f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/70f143fe1e85692f431443e3623b3315b21ae5b3))

## [4.1.5](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.4...v4.1.5) (2026-12-04)

### :repeat: Chores

* **deps:** update dependency phpstan/extension-installer to ^1.4.4 ([002a406](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/002a406fc6350fa11d3bad3b728156bcb167e5f3))

## [4.1.4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.3...v4.1.4) (2026-11-20)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.3.7 ([7b49be8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7b49be806124235ff1dea29eeff2c4f3b177c5e7))

## [4.1.3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.2...v4.1.3) (2026-11-17)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.3.6 ([9c7b5a7](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9c7b5a7c3d073e56a079cc5a26aba4923ed1f734))

## [4.1.2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.1...v4.1.2) (2026-11-17)

### :bug: Fixes

* **deps:** require mcp/sdk ^0.9 and sylius/mcp-server-plugin ^0.3.1 ([090ac70](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/090ac70850c2aaaa8d1a88c2947b2551d6d1828d))
* **composer:** point homepage at the package page ([9249e8c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9249e8c0113f5711dd90f643780198c69597460d))

### :repeat: Chores

* **license:** re-check the sylius/mcp-server-plugin exception for v0.3.1 ([563cbb9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/563cbb9c4c5fe49b7ddb6833098166c9ad1fbc0a))

## [4.1.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.1.0...v4.1.1) (2026-11-06)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.3.5 ([953240d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/953240d7a9ecf8276e0f4f8c5d267d28afa2af10))

## [4.1.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.0.3...v4.1.0) (2026-11-05)

### :sparkles: Features

* **write:** an explicit null in writes.drafts removes a built-in draft rule ([31fdfe8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/31fdfe8ae28408bc4f8a4c0b37b03b09cfc7e213))

## [4.0.3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.0.2...v4.0.3) (2026-11-05)

### :bug: Fixes

* **security:** keep agent edits of live products as drafts by default ([be4f8d2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/be4f8d2dbe0b5460d6a233769a05fbfebe0a972a))
* **security:** report an audit channel no handler writes ([1e64cfa](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/1e64cfa962ff97b6b36965648091c9806bb7db99))

## [4.0.2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.0.1...v4.0.2) (2026-11-05)

### :bug: Fixes

* **security:** AUD-053 F01 — replace customer identifiers with placeholders ([9de7d9e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9de7d9ecc2b291db4973543ac3f31cb78ac427d0))
* **security:** no default role for high-risk tools ([e256a25](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e256a25630d98c7f6804e93d5b05e918f3184780))

### :white_check_mark: Tests

* **security:** AUD-053 F01 — fix the hygiene test namespace (PSR-4) ([991fe2d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/991fe2dd640771335bdcf19d915359d557a81378))
* **security:** AUD-053 F01 — add the customer-name hygiene test ([e1cead6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e1cead69d99fa81d64b2e76055e98b6b0854d656))

### :repeat: Continuous Integrations

* **license:** except sylius/mcp-server-plugin v0.3.0 from the licence gate ([99536b7](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/99536b730e0f51127d70637942f3e917c0a28211))

## [4.0.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v4.0.0...v4.0.1) (2026-10-30)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.3.4 ([970215d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/970215d153b951efbb6fecda37117b2e61c3f1a4))

## [4.0.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.12...v4.0.0) (2026-10-26)

### :boom: BREAKING CHANGES

* requires symfony/mcp-bundle 0.13, whose configuration moved under mcp.servers.<name>; application-level mcp config (app, version, client_transports, discovery, http) must be migrated. Server instructions are now set via mcp.servers.sylius_shop.instructions. Koh\SyliusMcp\Mcp\KohCapabilityLoader is removed.

### :sparkles: Features

* **deps:** sylius/mcp-server-plugin 0.3 with mcp/sdk 0.8 ([c3035f6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c3035f659a45f50773d497f87daca494842e2cf4))

## [3.0.12](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.11...v3.0.12) (2026-10-18)

### :bug: Fixes

* admit PHP 8.3 and test the floor on it ([9ebb28e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9ebb28e00b30dea2bfa949ca0a67950e6662e21e))
* **docs:** add installation steps to the README ([603ce75](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/603ce75fe37ee854ac49971e2c24bb188019cf7e))
* **docs:** write the README in English throughout ([5e5b577](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5e5b57719af18a0e93e19bd83703e76d15ed8385))

## [3.0.11](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.10...v3.0.11) (2026-10-17)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.4.3 ([ef20e74](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ef20e74c1d2297c0f95983ea30d86bc62d1250bd))

## [3.0.10](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.9...v3.0.10) (2026-10-16)

### :repeat: Chores

* **repo-templates:** sync ([5ede676](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5ede676b6de5d7a0dc44407ba7af90c5efe4334f))

## [3.0.9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.8...v3.0.9) (2026-10-14)

### :repeat: Chores

* **repo-templates:** sync ([5093cfc](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5093cfc998c34d15897d194032e15da071289ebd))

## [3.0.8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.7...v3.0.8) (2026-10-13)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.4.2 ([dd105de](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/dd105de537977a891ab885569b25c11bb0b82be9))

## [3.0.7](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.6...v3.0.7) (2026-10-13)

### :repeat: Chores

* **reuse:** annotate the tooling files the mirror strips ([3de43af](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3de43afd23b0c44d8832ffd23e0c94dc292b4c1b))
* publish to GitHub and Packagist ([f4c75b3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/f4c75b3f4747514b9f56a3ac9377a1823904f9a7))

## [3.0.6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.5...v3.0.6) (2026-10-09)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.3.1 ([10b8b6f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/10b8b6f43d20c33536d0a565e1faf39d28ca01c0))

## [3.0.5](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.4...v3.0.5) (2026-10-07)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.3.0 ([66384a6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/66384a69e7f2efbdc1c625f5e03fc888a23544a5))

## [3.0.4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.3...v3.0.4) (2026-10-06)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.4.1 ([a856e0e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a856e0e33f416c2a4fcf97926314d9e5ed33c59c))

## [3.0.3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.2...v3.0.3) (2026-10-05)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.17 ([d37898f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d37898f2294ee4a712c9e30d5016f76d6de37d09))

## [3.0.2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.1...v3.0.2) (2026-10-04)

### :repeat: Chores

* **repo-templates:** sync ([7d8e739](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7d8e7391ce092059cf1e08a334146c78df1279f3))

## [3.0.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v3.0.0...v3.0.1) (2026-10-04)

### :bug: Fixes

* **deps:** accept Sylius 2.2.9 again ([01a9e99](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/01a9e99367abd595d04f57d6866fb9ce457c5e6d))

## [3.0.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v2.1.0...v3.0.0) (2026-10-03)

### :boom: BREAKING CHANGES

* browser-based MCP clients on other origins must be listed in koh_sylius_mcp.allowed_origins.
* complete_checkout is switched off by default (handbook: no financial transactions by agents) and, when switched on, needs preview and confirmation. high_risk tools without confirm only return a preview. In the default mode create_product/import_product create disabled products, create_article does not publish, and update_product on enabled products is refused.

### :sparkles: Features

* **write:** allow update_product on live products ([2a0b18b](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2a0b18b1e106e7f9bde4c48b93e177c36efaf544))
* **write:** drafts before live, dry run and confirmation for write tools ([e1defc9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e1defc96eafb38dd019d5a2336b54001c1fd9efc))
* **mcp:** resources, prompts, server instructions and version negotiation ([0d727a6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/0d727a6ab79e59589f1ab57cd47b68c64d74133e))
* **audit:** audit log per tool call ([fb3a185](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/fb3a1856827beb2393f4a3c8308e9827c5cc4f05))

### :bug: Fixes

* **http:** validate Origin at the MCP endpoint, CORS allow-list instead of * ([b34cdd4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/b34cdd497c7df65167efb2067497a1ded79b8d80))

### :white_check_mark: Tests

* **mcp:** cover channels, attributes and options resources and the handlers' supports() ([ef8e230](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ef8e230d2556521db189d6f0beecc2882ecaf6bf))

## [2.1.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v2.0.0...v2.1.0) (2026-10-03)

### :sparkles: Features

* **output:** mark shop content in tool output as UNTRUSTED ([162b6eb](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/162b6eb76557c8172717bee40ae20abba116eb14))

## [2.0.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.39...v2.0.0) (2026-10-03)

### :boom: BREAKING CHANGES

* fetch_product now comes from this package instead of the plugin and returns a compact object (code, name, slug, description, shortDescription, enabled, mainTaxon, variants[].code) instead of the shop API's raw JSON-LD. The server card lists the tools of the MCP registry instead of the AgentSkillRegistry.

### :sparkles: Features

* **policy:** tool policy for every MCP tool, annotations and switches ([3da707e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3da707edf13cb21eec345190a929addb40e2578e))
* **security:** tools run with the rights of the token's user ([823b3c8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/823b3c813ba51e729c18e95671baba9e3620f70e))

## [1.2.39](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.38...v1.2.39) (2026-10-03)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.4.0 ([1faf20c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/1faf20cc2f474a3939ca7e6be5642a41190b0fb5))

## [1.2.38](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.37...v1.2.38) (2026-10-02)

### :repeat: Continuous Integrations

* follow composed-default-pipelines on the rolling major tag ([2dd83ac](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2dd83ac2792f0444dbf76307129a265a3717b397))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.27 ([a8b83c5](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a8b83c52d458076d9f1086c779a85dc41e4f2fbf))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.26 ([2bfefa9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2bfefa94dd3a23f39b5e193ae3c1d66c828ac0d6))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.25 ([8d655d2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/8d655d20bae7d05d543b96560b69b96e6db2c8b1))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.23 ([69bfc96](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/69bfc962a4b680f1748f9b0c3e5f95e7b3d31562))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.21 ([9befd74](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9befd740e6ffafc8c11d73bb23490562700ea7a6))

### :repeat: Chores

* **repo-templates:** sync ([44cca9c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/44cca9cc06db0362957e8cbed258b0785fd1eaba))

## [1.2.37](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.36...v1.2.37) (2026-09-30)

### :bug: Fixes

* **deps:** update composer packages ([a724a55](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a724a55c969c1150ba7d37a6b39746cded780e74))

### :repeat: Continuous Integrations

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.20 ([9c0df56](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9c0df568b33178b108e329e9c5721d1a5166ed03))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.19 ([5cba854](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5cba85403fb4200f7b4d7f2eab2414771e606f7f))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.18 ([a62d97c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a62d97cd71ae707482e8b23aa35ab74b7d3807de))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.17 ([3329907](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3329907e8db1379cdc13dd7a2ed60ecfb5f3dc72))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.16 ([0deceda](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/0decedac87e3e1132a50712dcb1fe89e2f378b38))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.12 ([421d312](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/421d312d47c36ad12ebc63bea33ad1f58eff9b54))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.10 ([6414c86](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6414c86f714ca1c7b5f130d438c7d29d50a63298))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.9 ([bb1c32a](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/bb1c32a404f95cb775b4130b6754d1c43e64c89c))

## [1.2.36](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.35...v1.2.36) (2026-09-28)

### :memo: Documentation

* add SECURITY.md ([5d5573b](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5d5573b821683c0d70308098b602107b8e4f38ff))

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2.21.4 ([70b4253](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/70b4253d6292969398769cc8a6115364c1b27725))

## [1.2.35](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.34...v1.2.35) (2026-09-27)

### :repeat: Chores

* **deps:** update composer packages ([c4fe9bf](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c4fe9bfb714ae1b99b4b4a8810ef16adf1219de3))

## [1.2.34](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.33...v1.2.34) (2026-09-26)

### :bug: Fixes

* **deps:** update dependency php to >=8.5.11 ([ef4ae0b](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ef4ae0b254f45559e4e603b72dc8b6a15fdcc450))

## [1.2.33](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.32...v1.2.33) (2026-09-24)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.15 ([3914665](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/39146659c51d92a5146278ec1d8723d5333c2196))

## [1.2.32](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.31...v1.2.32) (2026-09-17)

### :bug: Fixes

* **deps:** update dependency sylius/mcp-server-plugin to ^0.2.0 ([4266bda](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/4266bdadd482f21cf941005ec785d8efea9e04eb))

## [1.2.31](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.30...v1.2.31) (2026-09-16)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.3.4 ([c610b5d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c610b5d952b5f9df5017f2a88bfa3458febddb11))

## [1.2.30](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.29...v1.2.30) (2026-09-14)

### :bug: Fixes

* **docs:** Markdown-Hygiene fuer lint:markdown ([0157289](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/01572894c0d7bd6d6b81f3a0d6a5609f165b35b6))

## [1.2.29](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.28...v1.2.29) (2026-09-13)

### :repeat: Continuous Integrations

* release with yasrt ([d223c22](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d223c2230c866e2b0daa3bf8d2d3b7155ea6f76a))

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.14 ([c6c59c1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c6c59c10d99e792cb017fcf685d9023d27dc9a1b))

## [1.2.28](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.27...v1.2.28) (2026-09-10)

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v2 ([b3ddbc4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/b3ddbc40e49f3356e6f344d8e0961dcb709d1f5c))
* **deps:** update dependency phpunit/phpunit to ^13.3.3 ([cc09e71](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/cc09e71632dc16cecbb38b7c3c1e3cf6a9a8bf08))

## [1.2.27](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.26...v1.2.27) (2026-09-04)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.13 ([0a64e81](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/0a64e811519f284c5ffc12963067fa873cedc4e8))

## [1.2.26](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.25...v1.2.26) (2026-09-03)

### :bug: Fixes

* **deps:** update dependency sylius/sylius to ^2.2.9 ([153ec25](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/153ec25a1aea0f7a4b4b8490639a053e5bbd1354))

## [1.2.25](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.24...v1.2.25) (2026-09-02)

### :bug: Fixes

* **deps:** update dependency php to >=8.5.10 ([235888f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/235888fc6ad63cad055c6c07acaed01d3924f3c1))

## [1.2.24](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.23...v1.2.24) (2026-09-01)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.12 ([abab189](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/abab1898894033677414e79b75f770135afbb37b))

## [1.2.23](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.22...v1.2.23) (2026-09-01)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.11 ([734df6f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/734df6f7de5daa0ab3796977d039c8ee4eb827bb))

## [1.2.22](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.21...v1.2.22) (2026-08-31)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.10 ([54b2385](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/54b2385cbb8ff43a75aff03b21013fc2ede55996))

## [1.2.21](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.20...v1.2.21) (2026-08-28)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.3.2 ([6eaa26d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6eaa26d1101b1e3138feb09fa2c8151288deabb3))

## [1.2.20](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.19...v1.2.20) (2026-08-23)

### :repeat: Chores

* **deps:** update dependency phpstan/phpstan to ^2.2.9 ([6fe1460](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6fe1460d5bf8792637a041ba4f17c974d40d6941))

## [1.2.19](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.18...v1.2.19) (2026-08-22)

### :repeat: Chores

* **repo-templates:** sync ([b95c726](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/b95c7269851714e0221a793b56a10d0513aa28a3))

## [1.2.18](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.17...v1.2.18) (2026-08-15)

### :repeat: Chores

* **ci:** enrol the Renovate bot's signing key ([15a9cc1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/15a9cc125fb09728e923fdef9b6c1689c4b5d130))

## [1.2.17](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.16...v1.2.17) (2026-08-14)

### :bug: Fixes

* **deps:** pin mcp/sdk back to ^0.3.0 so the package can be installed ([7effeb6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7effeb6df8362c78a81419120bba043a6b1bbdb6))

## [1.2.16](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.15...v1.2.16) (2026-08-14)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.3.1 ([be852e4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/be852e4500d96d9b2084ab80f67d0a876cc7f4d9))

## [1.2.15](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.14...v1.2.15) (2026-08-14)

### :bug: Fixes

* allow the infection extension installer plugin ([393ba08](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/393ba08ffb690c3a309817aa66cf87cf19266e97))
* **deps:** update dependency mcp/sdk to ^0.7.1 ([eac65e4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/eac65e4ef106e350f7dfa6e241b4b6d35125be2d))

## [1.2.14](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.13...v1.2.14) (2026-08-13)

### :bug: Fixes

* **deps:** update dependency mcp/sdk to ^0.7.0 ([2c23034](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2c23034225d6e8ad55716e9de0304a710ac651ab))

## [1.2.13](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.12...v1.2.13) (2026-08-13)

### :bug: Fixes

* **deps:** update dependency sylius/sylius to ^2.2.8 ([e16fcd9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e16fcd9bae8f40db6e27401ef13daf85c95c2802))

## [1.2.12](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.11...v1.2.12) (2026-08-12)

### :repeat: Chores

* **deps:** update dependency phpunit/phpunit to ^13.3.0 ([11d3f0b](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/11d3f0b7a2f606dbd5a95e1aa592a6d06a2f2bde))

## [1.2.11](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.10...v1.2.11) (2026-08-12)

### :bug: Fixes

* **deps:** update dependency php to >=8.5.9 ([ed3e071](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ed3e071de02a8d4da2401bfc0a68968143e912cf))

### :repeat: Chores

* **deps:** update phpstan packages ([73421ec](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/73421ecae2e49caef154616a682b0f8a978d0ccd))

## [1.2.10](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.9...v1.2.10) (2026-08-12)

### :repeat: Chores

* **deps:** spell out the patch digit in the mcp/sdk constraint ([12ecbac](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/12ecbacf2bf223162f5e0448eb5d7577a9447601))

## [1.2.9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.8...v1.2.9) (2026-08-12)

### :bug: Fixes

* **deps:** constrain mcp/sdk to what the server plugin allows ([cf8dafc](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/cf8dafc05ef2beb8595aac16a4901e2f15ec154d))

## [1.2.8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.7...v1.2.8) (2026-08-12)

### :bug: Fixes

* **deps:** update dependency sylius/sylius to ^2.1.15 [security] ([27a0fbc](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/27a0fbc7fec9047bbd785669573f07ce447be7cd))

## [1.2.7](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.6...v1.2.7) (2026-08-11)

### :bug: Fixes

* **deps:** update dependency mcp/sdk to ^0.7 ([f944696](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/f9446961dd1704448c533e742edf6882e82cfcdf))

## [1.2.6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.5...v1.2.6) (2026-08-07)

### :bug: Fixes

* **deps:** cap mcp/sdk back at ^0.3, ^0.7 is unsatisfiable here ([a1bc106](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a1bc106456ad90c7709ca7fa5d2fbb3cbf0c3c69))
* **deps:** cap mcp/sdk back at ^0.3, ^0.7 is unsatisfiable here ([979e878](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/979e8782a528cd9b74c4869e28443b1fe9bda4d4))

### :white_check_mark: Tests

* cover McpEndpointProvider and the bundle's extension wiring ([dc922bf](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/dc922bf04e078bb06b8663caee116340798a8761))

### :repeat: Continuous Integrations

* follow the composed pipeline on [@1](https://git.ole-hartwig.eu/1) instead of an exact pin ([64c9f38](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/64c9f38a5bd8604713c5ba83f7f0cb12f62315e1))

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.36.10 ([040cb25](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/040cb2539176230d070ef2a19af4a5ef0acc8ca5))

## [1.2.5](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.4...v1.2.5) (2026-08-05)

### :bug: Fixes

* **deps:** require mcp/sdk and the Symfony components the bundle uses ([ae6eec0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ae6eec06d19e62b0fbd4cb9390efa4fe0309d8cb))
* **deps:** update dependency mcp/sdk to ^0.7 ([769d733](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/769d733e09c12364eb5e47b8aa7dc1b8f12dee26))

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.36.6 ([360d2ab](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/360d2ab97fb984b7614bec750d5ef84a83debdd8))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.36.8 ([7857d84](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7857d842ac826e8b9b944a82342413b1a4ba93b5))

## [1.2.4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.3...v1.2.4) (2026-08-04)

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.32.4 ([d44deeb](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d44deeb096fe3e56c9ee8587e30171f518dc224c))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.32.5 ([05bf1f4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/05bf1f49085ac68aadd9b73305db327b45ea5353))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.32.6 ([d22d973](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d22d973c1c1d1b67fb070ab4da42aedf69f83f32))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.32.7 ([26cd290](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/26cd290ab7faec9353020a97dbc783081dfad01e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.33.0 ([43f056f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/43f056f97b4aacaf94b75719f11ef6125a139342))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.34.0 ([d31e6e8](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d31e6e82ffcd1d5610ff8c31cb2c8c9793d1a5b3))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.34.1 ([bc75826](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/bc75826d1d7d8cbf830d9c9ed021445920484440))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.34.2 ([5e9f882](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5e9f88207c4e38948d67bde39db157491d3292cd))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.35.0 ([7d638fa](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7d638fa8c597a38eb719dbbdd2a631441906065e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.35.1 ([cb7917d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/cb7917d4baa92822a2a2dc6f51bbbf9012b87c35))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.35.2 ([5da105f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5da105f3aeec05dfa2e6b681112689f21cabbf0a))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.36.0 ([216bbd1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/216bbd1ce79b268068fda6937836d9cd019784ca))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.36.4 ([873720d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/873720db815c368f7ce723b867263d7a6c950786))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.36.5 ([3671e25](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3671e25a49dfe5e05443082b1011a184e078a1b0))
* **deps:** update dependency phpunit/phpunit to v13 ([3a01693](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3a01693ea7ac51f3caa477a95768af06b953f42e))

## [1.2.3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.2...v1.2.3) (2026-08-01)

### :bug: Fixes

* **phpstan:** resolve all 7 level-8 findings without suppressions ([b16db92](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/b16db929aef3fdffe6441160c23dd6e4076728d9))

### :zap: Refactor

* **phpstan:** use the shared level-8 standard ([905e0db](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/905e0dbf6ba57c5d19efbbd60243aa6ad6b0ec70))

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.32.2 ([bd12f3b](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/bd12f3b5ea2d00e754665a0675c054b7690b4e3a))

## [1.2.2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.1...v1.2.2) (2026-08-01)

### :repeat: Chores

* **ci:** declare PHP 8.5 in .mise.toml instead of inferring it ([1cde944](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/1cde944f23fd6732b484e8fa4afb7b9235283f61))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.10 ([f43b733](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/f43b733c5a390742057b7649b4d47b51da00c485))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.11 ([957a005](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/957a0053564f3948ae7116dba602e13095e5959b))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.13 ([735b7fd](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/735b7fdc3703a1f5cdcf33e3800ab16611234a11))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.15 ([abe487a](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/abe487adf20ea9c1f3e98225a90b888978c11b55))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.16 ([66c9190](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/66c9190aea2b25f82daf7ad2f99e98bf16698e7c))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.17 ([ccd3952](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ccd39520fff161b0e72e3affda292619aced14f1))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.18 ([45943f6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/45943f603e2f67faa2190f3dda43051d20c0e681))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.19 ([1383c6b](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/1383c6b9a12efc4996dfb4da167dfa74180c5189))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.20 ([fd77e8e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/fd77e8e8efe83f000656bd48f378468ec7ebfc2d))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.21 ([5b0ef15](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5b0ef1572e99a1fb4ec956f5c4687ef3d837689a))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.22 ([f9dab2d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/f9dab2da37d3165bcdea21e5f1fc8838485d5640))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.4 ([2d832c0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2d832c0488aea7ce12523a1dbd74283fc88fb74d))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.5 ([181cc69](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/181cc69801f6be048e5bd32dae4434a6c4e490e1))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.8 ([514abe7](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/514abe79e3b074b67facc97842046cebb887386f))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.9 ([0e32e67](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/0e32e673ae593d71bb11c9a747fdd7ce25dc078e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.0 ([96d8a73](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/96d8a7395c4fe2733364a84f167fa62925890e0f))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.1 ([bd92dc1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/bd92dc1254f0e9b8f7b0eaf7d85d2ce15a31e302))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.10 ([7a331b0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7a331b020c773b66007346093663bd3d9a5cc268))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.11 ([5ad7926](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5ad792684a0c7b08aa6b1a2c99af6e316201f37c))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.12 ([21b7488](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/21b74888cafe21ffa83474163b2186e3ba5a3991))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.13 ([3b1781c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3b1781cebef0b53d15abdd58dd31f734de51ad86))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.14 ([c3a30ea](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c3a30ea15054fe4a1fff56ee5e66739ad85309c1))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.15 ([da0b179](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/da0b179d4afbe32c89ce34dc89486d893a7de9fe))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.17 ([62a6c7c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/62a6c7c28c05d718582bac575e577fedccb8fb84))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.18 ([6cfaa03](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6cfaa0329d0b1a31afe907d8aaedc0eeff5fedcc))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.19 ([2c52777](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2c52777800238435c07895269ca54437aef44b48))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.2 ([a318e3c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a318e3c2f63789186e8ba4093ae51806a6359070))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.20 ([c400dc0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c400dc062ba626aaf307f768030503e427fa8e91))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.21 ([44ad086](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/44ad086af9bc1bea735a8d5463799f18a32bf6b6))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.22 ([50fceab](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/50fceab3b08a2227f2023a9be1597cfccc3d7ed2))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.23 ([e55867a](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e55867a908839071e6b03be792f50a94d9fc700d))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.24 ([04260a7](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/04260a7147aabafde40a9b1641136994b8daa834))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.4 ([86e1db0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/86e1db052e50a54a1126992271b8a9037a5ad3cc))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.5 ([2eda5c3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/2eda5c3d847a7b07a63b37d93b98b1053a2c5653))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.6 ([4c52c9a](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/4c52c9a9d09e5beb1963bbe24472c96bc394cc5d))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.7 ([896fb5d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/896fb5dcc528d93d327194abbb3dd63c281e13b4))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.8 ([8264c1d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/8264c1d19ded7547e8083949cc3bb8fa1bffe4da))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.27.9 ([ed5570e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ed5570e1bf6876994638b52bec2b1095b290609c))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.28.0 ([660390d](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/660390d99766cb8f075d3d82e235e83d1ca5ef05))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.28.2 ([5a9bcc1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5a9bcc18d13326e11f9fb03ae7cb7054109337cb))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.28.3 ([e7dc993](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e7dc99328d938ad253a89163e68e17ebd5cb8320))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.28.4 ([21bb959](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/21bb959995efa22e53c97691417012fccb21479c))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.28.5 ([8794501](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/8794501c5084b8f1ad1b2338853ce60108b8eb53))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.28.6 ([e0ee724](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e0ee724f777b622d015340e39ba805542d86af23))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.29.0 ([3ba161e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3ba161ea13d0eb92589c86bb28fcb5b8d8875acd))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.29.2 ([a7a6817](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a7a6817df8e7e250c93152c91cc04f71b28fdf3e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.30.0 ([dfc8f77](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/dfc8f7771d2d7e92e439495e635ebc278de80e4e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.30.2 ([17398b6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/17398b6af5dd17ee848ed67544bc4ec8eb54e65b))

## [1.2.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.2.0...v1.2.1) (2026-07-28)

### :bug: Fixes

* bound the product search tool at both ends ([3dc7c94](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3dc7c94f5cd73d39c2ee40e1902f00a867460ea7))
* drop Moselwal from the copyright line and correct the CI licence header ([a444071](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/a44407102b39e6fd6151de9eda4a5ac450ff6137))

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.0 ([b28c366](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/b28c3667fb8863a0b9f6a97d5c7f6d2fc701f3e0))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.26.3 ([d43e802](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d43e8022d7ffec5f9cfde894c43cf281331c72d2))

## [1.2.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.1.0...v1.2.0) (2026-07-28)

### :sparkles: Features

* add REUSE-compliant licensing metadata and contributor docs ([8c4fe10](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/8c4fe10d053ae6496fccd3390383b4b7b1d8335a))

### :repeat: Chores

* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.25.0 ([3bbef79](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3bbef790f0c8caddae199701e3cc7c24defabb90))

## [1.1.0](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.0.1...v1.1.0) (2026-07-28)

### :sparkles: Features

* publish the MCP server card ([42b96f6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/42b96f6598e45ce584405e2ed265ab878c9026a7))

### :bug: Fixes

* repair a PHP syntax error in ContentAwareProductSearchTool ([90dbb29](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/90dbb2947d352366aa1167c62c0deabda391ef6a))

### :repeat: Chores

* **ci:** composed 1.18.6 (dep-proxy-free) — retire the proxy ([1b263c3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/1b263c31744caafc15adebfeab7bc7ac8dfa9472))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.18.3 ([0f63127](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/0f63127e05d0a5f7e11cd6e74a4da5bff1a4bd85))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.1 ([d069c73](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d069c73ad92ee30a255ceb042b03038776406273))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.10 ([79f98fa](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/79f98fa788f797b2d27fa23e97c49dea6848ef0b))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.11 ([e5488f3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e5488f32948d5137ad448d213adad039874853e2))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.12 ([c039d2f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c039d2f8105365db886472e3a643d9e652327c5e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.13 ([477ff81](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/477ff810e227bd6a13456ffde3a3239b6d19b023))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.2 ([86cea4f](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/86cea4faf5d9fddea2a1b16b2fed71a084b56f2e))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.3 ([dc452e4](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/dc452e42cdb89c4376d77a9837a4d9c1d23ca2ef))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.4 ([53dab20](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/53dab2072994e87dc6f9c0c5234615c0476f16e8))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.5 ([6f07ef3](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6f07ef3e4cbdcc667d8cc186f9bfb333d60d8503))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.6 ([d75fe29](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d75fe297b77f8cf2987e856037d2d01ba8ce40c0))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.7 ([3654994](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/36549944ae991c03e2963b8769578f154eed7d64))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.23.8 ([de61228](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/de61228146366527e4792477f1a9315f2c6ef8e3))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.24.0 ([d18d4b6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d18d4b624ab8117c2867e9c5230fd913e8580dbe))
* **deps:** update dependency devops/ci-cd-components/composed-default-pipelines to v1.24.1 ([6d921ca](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/6d921ca9c91d80370a2e3ed697ce1bea74763515))

## [1.0.1](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/compare/v1.0.0...v1.0.1) (2026-07-11)

### :bug: Fixes

* require sylius/mcp-server-plugin ^0.2 (was ^1.0, does not exist) ([27c6435](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/27c6435245c88d3c5cfe4ecbd33fd592707d2ced))

## 1.0.0 (2026-07-09)

### :sparkles: Features

* bump Sylius to ^2.1 (mcp-server-plugin requirement) ([7e67737](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/7e67737068eb42e060c88c056fa7a585bb76ae42))
* bundle skeleton ([8551192](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/85511921f73f670693752a5d20678b9466375841))
* content_product_search MCP tool (#[McpTool]) ([c20edd9](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/c20edd902736b3f6ddee9c96a315e6f9f3dd4b9a))
* DI services skeleton ([ad7d9c2](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ad7d9c2824c144dd6f6767e5877a44c53a1c284e))
* fetch_product MCP tool ([5b9bdfc](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/5b9bdfc0431661cba22fcd6d18689432936e0b3a))
* import sylius/mcp-server-plugin config ([13f4012](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/13f401262f1ef56ffd8b9b8ac6d4fe942edeb4b3))

### :memo: Documentation

* CLAUDE.md ([e10ba19](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e10ba1948c3ea006524dbcb6b050c50b4d643e50))
* trigger initial release (auth ready) ([ef26ffe](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ef26ffe79bc760dbfe951be453937e42be6dd98e))
* usage + first tool (triggers initial release) ([d3f1048](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/d3f10480329ee20a71a779f5821315f8c70a8bda))

### :white_check_mark: Tests

* ContentAwareProductSearchTool ([45cd761](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/45cd761fe06de9117c779f82e4d72601518b7c4f))
* FetchProductTool ([3065e9e](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/3065e9ed857f4d12c0cc12197291634df649859c))

### :repeat: Continuous Integrations

* minimal composer validate ([b6c479c](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/b6c479ce56796633c36672387273e49accccc791))
* use composed symfony-package pipeline (release + publish) ([dbc2b46](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/dbc2b4621415b788f7606e172d19c2d7883770c7))

### :repeat: Chores

* add .gitattributes (lean package archive) [fresh release trigger] ([ceb0f10](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/ceb0f103bb60e155491316b74057039c01c8c030))
* gitignore ([55f22f5](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/55f22f54a3e4518d177b06a6a52c9d3efeca3472))
* koh/ vendor + PSR-4 autoload ([471bbcb](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/471bbcbfc1f2ce2c3707442bbc34a96525692fe2))
* license ([9f1c660](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/9f1c660d02e0261be45b66a05c92a6cc2ccf2d31))
* scaffold composer.json ([e768a80](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/e768a80212621d60b9b48e0a512b81535108a3f8))
* scaffold README.md ([1e1eae6](https://git.ole-hartwig.eu/ai-ready-platform/platform/sylius-mcp/commit/1e1eae6f848a894daa70407ae833cbe5e22b772f))

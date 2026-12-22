# GT-FRAMEWORK-020 — Release and distribution verification

## Retomada

- **Feito e provado:** GitHub Releases v0.1.0 e v0.1.1; o ZIP público v0.1.1 foi instalado em consumidor Composer isolado e validado com o catálogo.
- **Decisões fechadas:** a tag v0.1.0 permanece intacta; o defeito do router do catálogo foi corrigido e publicado como patch v0.1.1.
- **Bloqueio atual:** `gouveatech/ui` ainda não está registrado no Packagist (endpoint P2 retorna 404).
- **Próximo passo:** o proprietário registra o repositório; depois, instalar pelo Packagist e conferir `source`/`dist`.

## Veredito

**APROVADO E PUBLICADO NO GITHUB; HOMOLOGAÇÃO PACKAGIST PENDENTE DO REGISTRO PELO PROPRIETÁRIO.**

As duas tags e releases GitHub foram criadas e verificadas. A primeira homologação do ZIP v0.1.0 revelou um defeito corrigível no router do catálogo instalado por Composer. A tag v0.1.0 não foi movida. O defeito foi corrigido, regressado e publicado como v0.1.1. A homologação do ZIP público v0.1.1 passou. Não declaro instalação pelo Packagist, nem `source`/`dist` do Packagist, enquanto o pacote não estiver cadastrado.

## Publicações

| Versão | Tag anotada | Commit alvo | GitHub Release | CI de código | Workflow de release |
|---|---|---|---|---|---|
| v0.1.0 | objeto `dcb8a8c9792248ce8c7aac23b5e60897ac0a62af` | `b54e10263828a4bcaa3d72eee7ec76870c95f487` | [v0.1.0](https://github.com/gouveatech/ui/releases/tag/v0.1.0) | [50935716644](https://github.com/gouveatech/ui/actions/runs/50935716644), 14/14 | [50936194308](https://github.com/gouveatech/ui/actions/runs/50936194308), sucesso |
| v0.1.1 | objeto `67c2e654f0f682e19e5c525614d9697dba5bade7` | `d1c1274f5dceebbe7262a2e5ab2be8c3f3588c30` | [v0.1.1](https://github.com/gouveatech/ui/releases/tag/v0.1.1) | [50940142243](https://github.com/gouveatech/ui/actions/runs/50940142243), 14/14 | [50940518307](https://github.com/gouveatech/ui/actions/runs/50940518307), sucesso |

Os workflows criaram as releases com `contents: write` e o `GITHUB_TOKEN` do próprio GitHub Actions. Nenhum token foi lido, solicitado ou impresso. A tag v0.1.0 continua apontando para `b54e102`; v0.1.1 aponta para `d1c1274`.

## Distribuição ZIP

As duas archives públicas foram baixadas do GitHub em 21/12/2026, após validar os alvos das tags.

| Archive | SHA-256 | Tamanho | Entradas | Resultado |
|---|---|---:|---:|---|
| v0.1.0 | `349d757b242ba98034774f9a177827b2f11970b7fa1af42c9324a0d91cf188cc` | 97.530 bytes | 99 | Arquivo e arquivos necessários presentes; caminhos de desenvolvimento ausentes. O catálogo instalado falhou pelo defeito descrito abaixo. |
| v0.1.1 | `e6bfc5aa1fdc4c78edd762bb0dcd625305fc65535045359b2b6f376e8377e546` | 97.788 bytes | 99 | Arquivo e arquivos necessários presentes; caminhos de desenvolvimento ausentes; consumidor isolado aprovado. |

Em ambos, o pacote contém `src/`, CSS, os três módulos JavaScript, exemplos, documentação, licença e `composer.json`. Não contém `vendor/`, testes, scripts, `.github`, `docs/ai`, `docs/mission`, cache, artefatos de build, `composer.lock` nem configurações de desenvolvimento. O PSR-4 `GouveaTech\\Ui\\` → `src/` foi carregado pelo autoloader do consumidor.

`gouveatech/design-system:^0.1.0` permanece a única dependência GouveaTech obrigatória de runtime. Core, MVC, Assets e Multitenant continuam opcionais. Para exercitar o catálogo, o consumidor adicionou Assets v0.1.0 separadamente e de forma estável.

## Achado no ZIP v0.1.0 e correção

O ZIP público v0.1.0 foi instalado como dist em um consumidor temporário. Executar `examples/catalog/router.php` a partir de `vendor/gouveatech/ui` reproduziu warning e fatal error: o router pressupunha que `vendor/autoload.php` existia dentro da raiz do pacote. Essa suposição só funciona no checkout de desenvolvimento.

Em v0.1.1, o router procura o autoloader do Composer nos diretórios ascendentes a partir do pacote e emite uma mensagem estática se não o encontrar. O consumidor de CI agora regressa o caso instalado por Composer e serve o catálogo por loopback. A constante pública `Ui::VERSION` e os banners do CSS/JavaScript também foram alinhados a `0.1.1`.

## Homologação do ZIP público v0.1.1

O consumidor Composer temporário instalou o arquivo baixado do GitHub como dist, sem repositório `path`, VCS, checkout local ou aliases. O Design System e o Assets vieram de versões estáveis públicas do Packagist; a UI veio do ZIP público v0.1.1. O repositório temporário `package` serviu somente para apontar o dist ao ZIP baixado do GitHub, por isso este ensaio não substitui instalação pelo Packagist.

Passaram:

- `composer validate --strict` e `composer audit --locked` online, sem advisories;
- autoload PSR-4, versão e registro dos 26 componentes;
- escaping de conteúdo, uso explícito de `TrustedHtml`, IDs únicos e recusa de URL `javascript:`;
- CSS, foundation e módulos JavaScript distribuídos;
- ausência de integrações opcionais no consumidor inicial; depois, Assets v0.1.0 foi instalado separadamente;
- router do catálogo instalado em `vendor/gouveatech/ui`, CSP estrita, CSS/JS com nomes hash e respostas HTTP;
- temas claro e escuro, tenants Aurora e Boreal e CSS distintos;
- formulário por POST com erros do servidor e submissão fictícia válida que não grava dados.

O cliente HTTP do teste não executou JavaScript; assim, o fluxo de formulário foi exercitado sem JavaScript. Tema automático, teclado, navegação visual e a matriz completa de navegador continuam cobertos pela CI do commit v0.1.1. A matriz não estabelece conformidade WCAG integral.

## Qualidade e auditoria

- `composer validate --strict`: passou.
- PHPUnit: 399 testes e 1.460 asserções; passou.
- PHP lint: 90 arquivos; passou.
- PHPStan máximo sem baseline: passou.
- `composer audit --locked`: passou sem advisories; o consumidor ZIP v0.1.1 também passou em audit online.
- GouveaTech Code Audit `scan --changed`: 10 arquivos, zero achados antes do commit de correção.
- `git-meta`: commit `d1c1274` com identidade autorizada, zero achados.
- CI final do patch: 14/14 jobs verdes em PHP 8.1–8.5, Ubuntu/Windows, navegador e consumidor Composer.

A tentativa inicial de `composer check` encontrou uma falha transitória de DNS no passo de audit. O `composer audit --locked` repetido e a auditoria do consumidor passaram depois; a CI final também terminou verde.

## Packagist pendente

Em 21/12/2026, `https://repo.packagist.org/p2/gouveatech/ui.json` retornou 404. Portanto, v0.1.0/v0.1.1 não estão indexadas e não há refs `source`/`dist` do Packagist nem instalação `composer require gouveatech/ui:^0.1.0` a declarar.

A ação restante do proprietário é cadastrar `https://github.com/gouveatech/ui` em [Packagist Submit](https://packagist.org/packages/submit/). Após isso, será necessário conferir a indexação de v0.1.1 e repetir a instalação exclusivamente pelo Packagist. O consumidor Composer do ZIP GitHub acima não substitui essa prova.

## Limitações comprovadas

A auditoria anterior não foi uma avaliação WCAG integral: não incluiu leitores de tela nem auditoria manual especializada. Firefox recebeu somente smoke visual; Safari e zoom real de navegador a 400% não foram validados. Esses limites permanecem documentados em `docs/ACCESSIBILITY.md`.

## Estado final

- GitHub: v0.1.0 publicada e preservada; v0.1.1 publicada como patch corrigido.
- Packagist: não registrado; cadastro manual do proprietário pendente.
- Homologação: ZIP público v0.1.1 aprovado; instalação Packagist pendente.
- Nenhum ambiente ou aplicação de produção foi alterado.

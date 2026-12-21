# GT-FRAMEWORK-020: UI Components e Temas (gouveatech/ui 0.1.0 candidata)

## Retomada

- **Feito e provado (main `9d5a8f0` e seguintes, CI verde):** pacote completo (motor de componentes, 26 componentes, temas por tenant, CSS, 3 módulos JS, integrações, catálogo de demonstração, homologação em navegador real, consumidor isolado e documentação). PHPUnit 396/1452 em PHP 8.1 e 8.5, PHPStan max sem baseline, navegador Chrome 159 aprovado.
- **Decisões fechadas:** reutilizar o Design System 0.1.0 como única fonte de tokens (camada `gt-ui` sobre `gt-base`/`gt-components`); a homologação de navegador usa o Chrome DevTools Protocol em PHP puro (sem Node); não há sanitizador de HTML (só escape e `TrustedHtml` explícito).
- **Bloqueio atual:** nenhum.
- **Próximo passo:** auditoria independente da candidata 0.1.0. Não foi criada tag, GitHub Release ou publicação no Packagist.

## Escopo e restrições cumpridas

- Repositório `gouveatech/ui`, candidata `v0.1.0`, Onda 1, Raia 1D.
- PHP `>=8.1 <8.6`, HTML5, CSS e JavaScript nativos, licença MIT.
- Nenhuma dependência de React, Vue, Tailwind, Bootstrap ou Node em runtime.
- Dependência de runtime: somente `gouveatech/design-system ^0.1.0`.
- `assets`, `core`, `multitenant` e `mvc` são opcionais (`suggest`) e só aparecem em `require-dev` para os testes de integração.
- Contratos publicados de MVC, Design System, Assets, Core, HTTP e Multitenant 0.1.0 usados sem alteração. Nenhum outro repositório foi modificado.
- Itens fora do escopo, não implementados conforme a missão: Form Builder, DataGrid, UI Live, Admin, CMS e editor visual.

## Entregas

| Área | Onde |
|---|---|
| Motor | `src/Component` (Prop, ComponentSchema, Props, Slots), `src/Render/RenderScope.php`, `src/ComponentRegistry.php`, `src/UiConfiguration.php`, `src/Ui.php` |
| HTML seguro | `src/Html` (Escaper, TrustedHtml, Attributes, UrlPolicy, Element) |
| Componentes (26) | `src/Components`: container, grid, stack, form-grid, card, button, link, badge, alert, label, field-error, input, select, textarea, checkbox, radio, radio-group, navigation, breadcrumb, tabs, accordion, dialog, dropdown, pagination, empty-state, loading-state |
| Temas | `src/Theme` (ThemeMode, TenantThemes sobre `TenantTheme` do DS) |
| CSS e JS | `resources/css/gouveatech-ui.css`; `resources/js/{tabs,dialog,dropdown}.mjs` |
| Integrações | `src/Integration/{Mvc,Assets,Core,Multitenant}` |
| Catálogo | `examples/catalog` (dados sintéticos, tenants fictícios `aurora` e `boreal`) |
| Verificações | `scripts/browser-check.php`, `scripts/consumer-check.php`, `scripts/component-docs.php`, `scripts/lint.php` |
| CI | `.github/workflows/ci.yml`: qualidade em Ubuntu e Windows × PHP 8.1 a 8.5; navegador em Ubuntu e Windows; consumidor isolado em Ubuntu e Windows. Permissão `contents: read`, sem fluxo de release. |
| Documentação | README, CHANGELOG, SECURITY, THREAT-MODEL, ARCHITECTURE, `docs/COMPONENTS.md` (referência gerada e verificada), `docs/THEMES.md`, `docs/ACCESSIBILITY.md`, `docs/INTEGRATION.md`, `docs/ai/README.md` |

## Resultados locais

| Verificação | Resultado |
|---|---|
| `composer validate --strict` | válido |
| Lint (`scripts/lint.php`) | 87 arquivos válidos em PHP 8.1 e 8.5 |
| PHPUnit | 396 testes e 1452 asserções aprovados em PHP 8.5.13 e 8.1.25 |
| PHPStan nível max, sem baseline | sem erros |
| `composer audit --locked` (online) | nenhum aviso de segurança |
| `component-docs.php --check` | referência atual |
| Navegador (Chrome 159, headless, CDP) | todas as verificações aprovadas |
| Consumidor isolado (`scripts/consumer-check.php`) | aprovado |

### Segurança (testes automatizados)

- **XSS:** carga hostil em conteúdo, slots e atributos de todos os 26 componentes, com parse DOM para garantir que nenhum elemento ou atributo perigoso aparece.
- **URLs:** 37 URLs hostis recusadas, entre elas `javascript:`, `data:`, `vbscript:`, mudanças de caixa, entidades, controle, zero-width, `//host` e `javascript&colon;`. 13 URLs legítimas aceitas.
- **Atributos:** `on*`, `style`, `srcdoc`, `srcset` e afins são recusados.
- **IDs:** IDs duplicados recusados (DuplicateIdException) e IDs gerados únicos por escopo.
- **HTML confiável:** `TrustedHtml` só vem de construção explícita (`fromTrustedSource`, que não é sanitizador).
- **Temas:** 20 configurações maliciosas recusadas (injeção de CSS, `url()`, `expression`, `}`, `<`, tokens não permitidos e contraste insuficiente).
- **Isolamento entre tenants e escopos:** configuração imutável, sem estado residual entre escopos, escopo por unidade de trabalho do Core.

### Navegador real (`build/browser/report.json`)

- **Matriz:**
  - 112 navegações: 7 larguras (1920, 1440, 1366, 1280, 1024, 768, 390) × claro/escuro × 8 páginas.
  - Nenhum scroll horizontal indevido.
  - Cores de tema e tenant iguais às do Design System.
  - Contraste de texto e de bordas aprovado.
  - Modo automático segue `prefers-color-scheme`.
  - Os 2 tenants independentes renderizam lado a lado com cores distintas.
- **CSP estrita** (`script-src 'self'`, `style-src 'self'`, sem `unsafe-inline` e sem `eval`):
  - Zero violações, zero erros de console e zero exceções.
  - A página de controle provoca 6 violações deliberadas e todas foram detectadas, o que prova que o detector funciona.
- **Teclado:**
  - Ordem de tabulação: 45 de 45 paradas alcançáveis em 1440 e 390; o link de pular conteúdo vem primeiro; anel de foco visível com contraste de pelo menos 3:1.
  - Tabs: setas, Home e End.
  - Dialog: Enter abre; o foco nunca chega a um elemento atrás do modal; Escape fecha e devolve o foco; o controle de fechar funciona.
  - Dropdown e Accordion também aprovados.
- **Sem JavaScript:**
  - Tabs funcionam como âncoras.
  - Disclosures nativos funcionam.
  - Dialog funciona por `:target`.
  - Paginação funciona.
  - Formulário com validação no servidor: o envio inválido marca 5 controles com `aria-invalid`, mostra 4 mensagens de erro de campo e um alerta de resumo; o envio válido, preenchido pelo teclado, mostra o alerta de sucesso.
- **Mídias:** `prefers-reduced-motion` desliga a animação; `forced-colors` sem overflow e com foco visível.

## Defeitos encontrados e corrigidos durante a missão

1. `UrlPolicy` aceitava `javascript&colon;alert(1)` e `jav&#x09;ascript:` como URLs relativas. Agora recusa `&` no primeiro segmento.
2. `RadioGroup` reivindicava IDs dos rádios internos duas vezes (risco de DuplicateIdException). Corrigido com `Radio::markup()`.
3. Campo sem dica esticava na linha da grade. Corrigido com `align-content: start`.
4. O catálogo gerava 404 de favicon, que aparecia como erro de console. Agora responde 204.
5. Espaçamentos ausentes nas seções do catálogo e na página de tenants (botão encostado no link). Corrigido com `gt-stack`.
6. Ajustes de tipagem para PHPStan max em scripts e testes. Os outros 5 problemas desta lista não afetavam a biblioteca; a correção 1 afetava, e foi feita antes de qualquer publicação.

## O que não foi verificado (sem declaração de conformidade integral)

- Leitores de tela reais (NVDA, JAWS, VoiceOver, TalkBack).
- Firefox e Safari: a homologação automatizada usa só Chromium.
- Zoom de 400% e espaçamento de texto (WCAG 1.4.10 e 1.4.12) além das larguras testadas.
- Auditoria WCAG 2.2 AA manual por especialista.

Detalhes em `docs/ACCESSIBILITY.md`.

## Publicação

- Commits na `main` de `gouveatech/ui` com identidade `Angelo Gouvea <256850759+angelogouvea-lab@users.noreply.github.com>`, sem coautoria:
  - `4ea09b5`: pacote completo.
  - `95b5e5e`: CI publica falhas do navegador como anotações (logs de job não são públicos) e usa actions em Node 24.
  - `e0c1ef3`: o probe conclui as transições CSS antes de medir cores.
  - `019b7cd`: relatório da missão.
  - `9d5a8f0`: uma nova tentativa, registrada, para erro de socket do host.
- **Falha de CI corrigida:** no runner Ubuntu, mais lento, a primeira execução mediu cores durante a transição disparada pela troca de esquema de cores (o valor intermediário `rgb(126, 157, 211)` e o contraste de 2,53 no botão). As cores finais estavam corretas; o defeito era do instrumento de medição, não da biblioteca.
- **Instabilidade do runner tratada:** no commit do relatório (`019b7cd`), o job de navegador no Windows falhou uma vez com `net::ERR_NO_BUFFER_SPACE`, um esgotamento de buffer de socket do host que não vem da página. Agora a matriz refaz a navegação uma única vez apenas para `ERR_NO_BUFFER_SPACE`, `ERR_CONNECTION_RESET` e `ERR_EMPTY_RESPONSE`, e registra cada nova tentativa em `report.json` (`transientRetries`). Qualquer outro problema continua reprovando na hora.
- **CI verde:** run 50915873646 de `e0c1ef3` e run 50917642630 de `9d5a8f0`, cada um com 14 jobs aprovados:
  - qualidade em Ubuntu e Windows × PHP 8.1 a 8.5;
  - navegador em Ubuntu e Windows;
  - consumidor isolado em Ubuntu e Windows.
- **Consumidor isolado local:** `git archive` do HEAD instalado num projeto limpo, aprovado.
- **Code Audit:** `scan --changed` e `git-meta` sem achados antes de cada push.
- Nenhuma tag, GitHub Release ou publicação no Packagist foi criada.
- A candidata 0.1.0 segue para auditoria independente.

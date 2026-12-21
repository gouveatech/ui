# GT-FRAMEWORK-020 — Independent UI audit

## Retomada

- **Feito e provado:** revisão dos 26 componentes, correções, 399 testes, consumidor isolado, navegador local e CI 14/14 no SHA funcional `2b0514bff030a814be92cdf8dbe0ae2009cdadbe`.
- **Decisões fechadas:** API pública e dependências permanecem iguais; o pacote continua sem tag, GitHub Release ou publicação Packagist.
- **Bloqueio atual:** nenhum defeito corrigível conhecido; não foi feita auditoria manual completa WCAG nem automação Firefox.
- **Próximo passo:** registrar este relatório, confirmar a CI do commit documental e liberar a reserva.

## Veredito

**APROVADO PARA RELEASE.** A auditoria encontrou dois defeitos reproduzíveis no pacote e fragilidades no instrumento de homologação. Os defeitos foram corrigidos com regressões e a verificação final passou. Não alterei contratos públicos nem dependências.

O código funcional aprovado está no commit `2b0514bff030a814be92cdf8dbe0ae2009cdadbe`. Não criei tag, release ou cadastro no Packagist.

## Escopo e contratos examinados

Usei como base o candidato `bece12fda9f17fbef8dceb5aa7b47771f47db91f` e li o relatório de implementação `GT-FRAMEWORK-020.md`, os contratos e a implementação do motor, os 26 componentes, o CSS/JavaScript, integrações, exemplos, testes e manifesto Composer.

Examinei `ComponentSchema`, propriedades tipadas, slots, composição, `RenderScope`, IDs, escaping, `TrustedHtml`, atributos, `UrlPolicy`, `ComponentRegistry`, configuração imutável e isolamento de tenants/scopes. Inspecionei especialmente `FormGrid`, `RadioGroup`, `Dialog`, `Dropdown`, `Accordion`, `Tabs` e `Pagination`.

O manifesto mantém `gouveatech/design-system:^0.1.0` como única dependência obrigatória. Core, MVC, Assets e Multitenant continuam opcionais. PSR-4 e arquivos distribuídos passaram na validação e no consumidor Composer. Não encontrei defeito adicional no motor, nas fronteiras de confiança ou nas integrações examinadas.

## Achados corrigidos

### 1. Paginação percorria todas as páginas

`Pagination::render()` iterava de 1 até `total`, apesar de exibir somente primeira página, janela corrente e última página. Reproduzi com `current=500000` e `total=1000000`: o processo PHP mediu 355,80 ms para produzir uma saída de 1002 bytes com sete links. O tempo inclui inicialização do processo.

Agora a lista de páginas visíveis é construída diretamente a partir da janela, com trabalho proporcional ao número de links exibidos. A regressão usa um milhão de páginas e confirma labels, links anterior/próxima e as duas reticências. Em um processo aquecido, 10 renderizações deram mediana de 0,432 ms, mínimo 0,422 ms e máximo 0,444 ms. Como a medida original foi uma execução fria e esta medição foi aquecida, não trato esses números como benchmark comparativo controlado; a correção comprovada é a remoção do loop sobre `total`.

### 2. Borda dos links de paginação tinha contraste baixo

Os links não selecionados usavam `--gt-color-border`, que compõe uma linha de apenas **1,51:1** contra o fundo no tema claro. Ampliei o probe de limites para botões, checkbox/radio, paginação e aba selecionada. Um controle positivo reaplicou o token antigo numa folha de estilo same-origin sob a CSP e o probe identificou os seis links fracos em 1,51:1.

O componente agora usa `--gt-color-border-strong`. Na matriz corrigida, os probes computados de texto e limites não encontraram falhas.

### 3. O instrumento de navegador podia mascarar falhas da aplicação

O retry anterior também aceitava `ERR_CONNECTION_RESET` e `ERR_EMPTY_RESPONSE`, erros que podem vir do servidor ou da aplicação. Agora somente `ERR_NO_BUFFER_SPACE`, registrado anteriormente como exaustão de socket do host, pode gerar uma única nova tentativa. Testes unitários confirmam que reset, resposta vazia e exceção JavaScript não são repetidos.

O stderr do servidor PHP deixou de ser descartado. O teste identifica tipos de warning, notice, deprecation, parse/fatal error e exceção sem copiar o conteúdo dos logs para o relatório; a execução final não emitiu nenhum desses diagnósticos. O ciclo Chrome limpa apenas o perfil temporário que criou e o relatório confirma que nenhum perfil permaneceu. Os perfis antigos não foram alterados.

O harness agora permite separar diretórios de saída e build por variáveis de ambiente, preservando os artefatos preexistentes do catálogo. A inicialização do Chrome passou a ficar dentro do bloco de limpeza e uma falha de startup não gera aviso secundário por versão ausente.

## Testes e evidências

### Qualidade local

| Verificação | Resultado |
|---|---|
| `composer validate --strict` | Válido |
| Lint PHP | 90 arquivos sem erro |
| PHPUnit | 399 testes, 1.460 asserções aprovados em PHP 8.5.13 |
| PHPStan máximo, sem baseline | Sem erros |
| `composer audit --locked` online | Nenhum advisory |
| `scripts/component-docs.php --check` | Referência atual |
| `examples/basic-usage.php` | Executado; escaping, recursos, integração opcional e recusa de URL insegura confirmados |
| GouveaTech Code Audit `scan --changed` | 11 arquivos, zero achados |
| GouveaTech Code Audit `git-meta` | Commit funcional com identidade autorizada, zero achados |

O consumidor temporário executou `scripts/consumer-check.php` sobre `git archive` do commit funcional. A instalação Composer e o audit passaram; `basic-usage.php`, CSS, módulos JS, tokens base, ausência das integrações opcionais e recusa de `javascript:` foram confirmados no pacote instalado.

### Navegador

Chrome 159 headless, DevTools Protocol, catálogo sintético em loopback e tenants fictícios `aurora` e `boreal`:

- 128 navegações de layout: oito larguras (`1920`, `1440`, `1366`, `1280`, `1024`, `768`, `390`, `320` CSS px), dois esquemas de cor e oito rotas/variantes. Sem overflow horizontal ou falhas de contraste de texto/limites.
- 24 medições de botões primário/secundário nos estados hover e active, tema claro/escuro e tenants base/Aurora/Boreal: nenhuma falha. O estado em repouso também foi medido na matriz.
- O controle positivo de contraste detectou a borda regressiva em 1,51:1; após a correção, o probe não indicou limites abaixo de 3:1.
- Overrides WCAG 1.4.12 carregados como CSS same-origin sob CSP estrita: fonte 16 px, line-height 24 px, letter spacing 1,92 px, word spacing 2,56 px, espaçamento de parágrafo 32 px; viewport e scroll width ambos 320 px.
- Controles de CSP detectaram violações deliberadas; o catálogo não registrou violações. Teclado, abas, diálogo, dropdown, acordeão, reduced motion, forced colors, fluxos sem JavaScript, formulário com validação no servidor e ausência de erros de console passaram.
- O servidor não registrou diagnósticos PHP e o perfil Chrome temporário foi removido.

O Firefox 159 gerou uma captura headless da página sintética de tenants em seu viewport padrão de 1366×768. O CLI não produziu captura quando solicitado a 390 px; não havia driver WebDriver disponível. Portanto, não declaro matriz responsiva, teclado, CSP ou console automatizados no Firefox.

As capturas e o relatório detalhado do navegador estão nos artefatos `browser-report-ubuntu-latest` e `browser-report-windows-latest` da [CI final](https://github.com/gouveatech/ui/actions/runs/50928957780).

## CI

Run [`50928957780`](https://github.com/gouveatech/ui/actions/runs/50928957780), no SHA funcional `2b0514bff030a814be92cdf8dbe0ae2009cdadbe`: **14/14 jobs verdes** — qualidade em PHP 8.1–8.5 para Ubuntu e Windows, navegador real nos dois sistemas e consumidores Composer nos dois sistemas.

## Limites

- Esta auditoria não é uma avaliação WCAG integral: não inclui auditoria manual especializada nem testes com leitores de tela.
- 320 CSS px é um proxy de reflow de uma viewport de 1280 CSS px em 400%; não substitui testar o controle de zoom real de cada navegador.
- O Firefox recebeu somente um smoke visual em seu viewport padrão; Safari e automação interativa Firefox não foram testados.
- Os 355,80 ms iniciais e a mediana aquecida de 0,432 ms não formam um benchmark controlado entre versões. A prova principal do defeito corrigido é o algoritmo agora limitado à janela visível.

Não há defeito corrigível conhecido em aberto.

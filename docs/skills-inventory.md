# ContaPro | Inventário de ferramentas

20/12/2026 · Windows com Codex Desktop e projeto no Ubuntu 26.04 via WSL. Escopo de inspeção inclui ferramentas expostas à sessão, configurações MCP identificáveis por nome, plugins, diretórios de skills, PATH, caches de navegador, dependências locais e fontes públicas. Não houve leitura de arquivos de ambiente, uso de contas novas, publicação ou contratação. Ausência no PATH ou na sessão não descarta uma instalação em outro perfil.

## Base encontrada antes da instalação

- PHP 8.5.4, Laravel 13.30.1, Octane 2.19.1, Boost 2.10.3, Ziggy 2.6.4, Pest 4.7.8, PHPUnit 12.5.33 e Pint 1.30.1 por `composer show --direct`. O `composer.json` já tinha alteração local. Não foi alterado nesta entrega.
- WSL com Python 3.14 e PyYAML. Após `source ~/.nvm/nvm.sh`, Node 22.23.4, npm 10.9.9 e npx atendem ao projeto. Um shell sem NVM não encontrou Node. Windows expõe Codex e Node. Não havia pasta local `.agents/skills` nem `.ai/rules`.
- Por `package.json` e `npm ls --depth=0`, Vue 3.5.42, TypeScript 5.9.3, Vite 8.2.2, Axios 1.20.0 e Day.js 1.11.23. **Inertia PHP 2.0.26 e cliente Vue 3.7.0**. A diferença de versões principais é um risco de integração a verificar em formulários, navegação parcial, histórico e progresso. A abertura das páginas funcionou. Não se concluiu incompatibilidade. O Boost retornou [documentação v2](https://inertiajs.com/docs/v2/the-basics/forms).
- Codex disponibiliza shell, pesquisa web, geração de imagem, automação de computador/navegador, Node, GitHub, Gmail, Calendar, Contacts, Drive, Pages, Sites, vídeo, automações, ferramentas de documentos, planilhas, apresentações, PDF, visualização e pets. O catálogo também sinalizou Figma e Product Design habilitados, sem ferramenta Figma chamável neste turno. Estado de plugin não comprova autenticação nem servidor MCP ativo.
- `php artisan boost:list-skills --no-interaction` encontrou inertia-vue-development, infer-conventions, laravel-best-practices, octane-development, tailwindcss-development e testing-best-practices no Boost. Disponíveis pelo pacote, sem cópia nova. O host já oferece skill-installer, skill-creator, imagegen, openai-docs, gerenciamento de plugins e Superpowers.

## Skills do repositório

[Diretório de instalação](../.agents/skills). Os arquivos vieram de ZIPs públicos do GitHub. O identificador do snapshot de cada arquivo compactado coincidiu com a árvore consultada na API. A cópia foi feita com o auxiliar do instalador oficial, preservando licenças e avisos disponíveis. Os links fixam a revisão. Não se executaram exemplos de terceiros em dados reais. O validador `quick_validate.py` do skill-creator aprovou os oito diretórios. Isso valida estrutura, sem atestar toda a cadeia de scripts.

| Skill e revisão de origem | Estado, licença e funcionamento |
|---|---|
| [frontend-design](https://github.com/anthropics/skills/tree/c82f95bc9d46711013adb11f692bcd915f559ce0/skills/frontend-design) | Instalada. Apache-2.0. Composição orientada ao assunto, aplicada como critério de revisão. Markdown local |
| [webapp-testing](https://github.com/anthropics/skills/tree/c82f95bc9d46711013adb11f692bcd915f559ce0/skills/webapp-testing) | Instalada. Apache-2.0. Os exemplos Python precisam de Playwright Python e navegador. Módulo Python ausente. Nesta auditoria usamos Playwright Node |
| [impeccable](https://github.com/pbakaus/impeccable/tree/ba1ff6f68a9f5ac8b0ef3275214765a0ec41a83f/.agents/skills/impeccable) | Instalada. Apache-2.0 e NOTICE.md. Contexto e detector executados com engine 0.1.51 em cache temporário. O lançador verifica a soma do binário e pode baixá-lo novamente. Sem PRODUCT.md. A referência local é docs/design-system.md |
| [ui-ux-pro-max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill/tree/2d52958f3e7ff0c32b8955f2693b9a8fee6f3222/.claude/skills/ui-ux-pro-max) | Instalada. MIT. Diretório autocontido do autor copiado para a estrutura Codex. Consulta Python local de UX executada. Conferir licenças dos ativos sugeridos antes de usar |
| [web-design-guidelines](https://github.com/vercel-labs/agent-skills/tree/18e8440f8e9eebe072fe1617bf19af957e942a97/skills/web-design-guidelines) | Instalada. Checklist local. MIT declarado no [README](https://github.com/vercel-labs/agent-skills/tree/18e8440f8e9eebe072fe1617bf19af957e942a97#license), sem LICENSE na raiz do snapshot. Confirmar termos antes de redistribuir o material |
| [playwright](https://github.com/openai/skills/tree/49f948faa9258a0c61caceaf225e179651397431/skills/.curated/playwright) | Instalada. Apache-2.0. Usar `.agents/skills/playwright/scripts/playwright_cli.sh` na raiz com Bash e npx. O wrapper chama @playwright/cli sob demanda, sem versão fixa. O teste usou a API Node isolada |
| [screenshot](https://github.com/openai/skills/tree/49f948faa9258a0c61caceaf225e179651397431/skills/.curated/screenshot) | Instalada. Apache-2.0. Captura de sistema depende do SO, sessão gráfica e permissões. Para navegador usar Playwright. Nenhuma captura da área de trabalho realizada |
| [contapro-design-system](../.agents/skills/contapro-design-system/SKILL.md) | Criada com skill-creator. Instruções locais e agents/openai.yaml, sob as regras do projeto. Sem dependência de execução |
| [emil-design-eng](https://github.com/emilkowalski/skills/tree/82d613b20ae1ef6e8c1951232d8f8edabf784f95/skills/emil-design-eng), [animate](https://github.com/emilkowalski/skills/tree/82d613b20ae1ef6e8c1951232d8f8edabf784f95/skills/animate), [review-animations](https://github.com/emilkowalski/skills/tree/82d613b20ae1ef6e8c1951232d8f8edabf784f95/skills/review-animations), [animation-performance](https://github.com/emilkowalski/skills/tree/82d613b20ae1ef6e8c1951232d8f8edabf784f95/skills/animation-performance) e [mobile-native](https://github.com/emilkowalski/skills/tree/82d613b20ae1ef6e8c1951232d8f8edabf784f95/skills/mobile-native) | Instaladas em 24/12/2026. MIT, LICENSE em cada pasta. Referência de design engineering e movimento. Só Markdown, sem scripts. Os textos citam `choreograph` e `pick-ui-library`, que não foram copiadas. Exemplos em React e Motion precisam ser traduzidos para Vue e CSS |
| [Superpowers](https://github.com/obra/superpowers) | Plugin 7.1.0 preexistente, MIT. Planejamento, diagnóstico e verificação. Sem duplicação |
| [skill-creator](https://github.com/openai/skills/tree/main/skills/.system/skill-creator) e [imagegen](https://github.com/openai/skills/tree/main/skills/.system/imagegen) | Integradas ao Codex. A primeira usa Python e PyYAML para validar. A segunda usa o serviço de imagem conforme plano, ou API com chave e cobrança própria. Nenhuma geração realizada |
| site-concept | Pendente. Sem vínculo confiável entre esse nome e um autor original com instalação e licença verificáveis. Não inferir repositório a partir do nome |

Skills locais de texto e scripts offline dispensam chave e tarifa de licença. MIT, ISC, BSD e Apache admitem uso comercial sob as respectivas condições de atribuição, avisos e redistribuição. A licença da skill não concede direitos sobre exemplos visuais, marcas, serviços ou saídas de modelos. Não incluir `.agents` no bundle público. Em atualizações, revisar diferenças, avisos, scripts de rede e revisão antes de substituir a cópia local. As instruções genéricas que citam o diretório global devem usar o caminho local equivalente.

## MCPs

Só o Boost teve processo local e resposta MCP validados. Nenhum servidor novo foi registrado. O pedido de instalação automática abrange as skills. Os pacotes abaixo são referências verificadas no registro npm, sem execução automática. No host Windows, o comando de um servidor WSL precisa iniciar no projeto Linux e carregar NVM quando necessário.

| Fonte | Estado, pré-requisitos, custo e decisão |
|---|---|
| [Laravel Boost](https://github.com/laravel/boost) | Instalado, MIT. `php artisan boost:mcp --no-interaction` via stdio respondeu a tools/list e search-docs. Consulta pública sobre formulários sem chave. Não registrado permanentemente nesta sessão. Evitar operações de banco e logs para auditoria visual |
| [Playwright MCP](https://github.com/microsoft/playwright-mcp) | Disponível, `@playwright/mcp@0.0.88`, Apache-2.0, Node ≥20 e navegador compatível. Gratuito, sem chave local. Sobrepõe o CLI para percursos simples. Usar perfil descartável |
| [Chrome DevTools MCP](https://github.com/ChromeDevTools/chrome-devtools-mcp) | Disponível, `chrome-devtools-mcp@1.17.0`, BSD-3-Clause no npm. Node 22.12+ na série 22, Chrome e npm. Sem chave local. Para traces e rede, revisar telemetria e desativar compartilhamento antes de usar |
| [Context7](https://github.com/upstash/context7) | Disponível, `@upstash/context7-mcp@4.9.15`, MIT, Node ≥20.18.1. Consulta remota sujeita a limites, chave ou OAuth conforme modo e plano. Preferir Boost no ecossistema Laravel. Não enviar código privado |
| [Figma](https://developers.figma.com/docs/figma-mcp-server/rate-limits-access/) | Serviço proprietário, acesso remoto autorizado ou aplicativo desktop compatível. Conta, permissões e limites por plano e assento. Pendente de autorização e de arquivo de design |
| [GitHub](https://github.com/github/github-mcp-server) | Conector GitHub disponível. Servidor oficial MIT separado, remoto via OAuth ou local com Docker/binário e token restrito. API sujeita a quotas e plano. Evitar acesso redundante |

## Bibliotecas avaliadas

Sem alteração do npm ou Composer da aplicação. As bibliotecas locais não precisam de chave. Exceto onde indicado, as licenças abaixo permitem uso comercial gratuito com os respectivos avisos.

| Biblioteca | Licença e decisão |
|---|---|
| [ECharts](https://github.com/apache/echarts) e [vue-echarts](https://github.com/ecomfe/vue-echarts) | Já instalados 6.1.0 Apache-2.0 e 8.2.0 MIT. Usar módulos para Sankey, séries temporais, zoom e tooltip. Verificar custo por rota |
| [Lucide](https://lucide.dev/license) | `@lucide/vue` 1.41.0 instalado, ISC e avisos herdados de Feather. Manter adaptador existente |
| [Tailwind CSS](https://github.com/tailwindlabs/tailwindcss) | 4.3.3 instalado, MIT, plugin Vite. Consolidar tokens antes de somar CSS. A origem e a licença comercial do bundle Metronic local precisam de comprovação antes de redistribuição |
| [GSAP](https://gsap.com/standard-license/) e [ScrollTrigger](https://gsap.com/docs/v3/Plugins/ScrollTrigger/) | Licença própria gratuita para o uso ordinário proposto, com restrições a produtos concorrentes. ScrollTrigger depende de GSAP. Adiar ambos, sem bloquear leitura por rolagem |
| [Three.js](https://github.com/mrdoob/three.js) | MIT. Renderização WebGL exige dispositivo compatível. Medir protótipo isolado de cartão, manter alternativa CSS e liberar recursos |
| [Motion](https://github.com/motiondivision/motion) | Núcleo MIT. Avaliar adaptador Vue somente se transições nativas forem insuficientes. Recursos premium fora do escopo |
| [ApexCharts](https://apexcharts.com/license/) | Licença própria. Faixa comunitária abaixo de US$ 2 milhões de receita, orçamento, financiamento ou equivalente anual, sujeita aos demais critérios. Verificar licença comercial e OEM para distribuição. Redundante |
| [Chart.js](https://github.com/chartjs/Chart.js) | MIT, Canvas. Segunda pilha de gráficos sem benefício identificado |
| [CountUp.js](https://github.com/inorganik/countUp.js) | MIT. Contagem pode mostrar quantias intermediárias enganosas. Preferir valor final estável |
| [SortableJS](https://github.com/SortableJS/Sortable) | MIT. Candidato para reordenação. Sincronizar estado Vue e DOM com chaves estáveis. Exigir alternativa por botões e teclado |
| [Tippy.js](https://github.com/atomiks/tippyjs) | MIT, Popper, repositório arquivado. Evitar nova dependência. Preferir informação visível ou detalhe acessível |
| [Alpine.js](https://github.com/alpinejs/alpine) e [Livewire](https://github.com/livewire/livewire) | MIT. Introduziriam outra gestão de DOM e estado sobre Vue/Inertia. Livewire também exigiria alteração Composer. Sem indicação atual |

## Produção visual

| Fonte | Disponibilidade e condições |
|---|---|
| [Nano Banana 3](https://ai.google.dev/gemini-api/docs/image-generation) e [Google AI Studio](https://ai.google.dev/gemini-api/docs/pricing) | Modelo e ambiente Google, proprietários. Interface com conta, API com chave ou credencial autorizada. Quotas e preço por modelo e saída. Confirmar termos comerciais e tratamento dos prompts por plano |
| [Seedance 2.5](https://seed.bytedance.com/seedance2_5) | Produto ByteDance. Acesso, conta e tarifa dependem do provedor, duração e resolução. Licença comercial da saída pendente de confirmação no canal contratado |
| [Higgsfield](https://higgsfield.ai/pricing) | Serviço proprietário por plano e créditos. Conta e credencial para eventual API. Conferir autorização comercial do plano e do modelo |
| [Blender](https://www.blender.org/about/license/) | Não encontrado no PATH. Disponível gratuitamente, GPL. Sem chave. Verificar direitos de modelos e texturas. Exportar ativos otimizados fora da aplicação |
| [FFmpeg](https://ffmpeg.org/legal.html) | Sem executável geral no PATH. Cache ffmpeg-1013 do Playwright não equivale à instalação do sistema. Gratuito e local. LGPL ou GPL conforme build, verificar codecs e patentes antes de distribuir |

Nenhuma assinatura, chave, geração de imagem, vídeo ou novo vínculo externo foi usado. Valores comerciais exatos dependem do plano e do volume. Cotar antes de autorizar. Para material promocional usar somente conteúdo fictício e ativos licenciados.

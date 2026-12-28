---
description: Crie páginas, verifique o manual e limpe o cache.
order: 2
icon: terminal
---

# Comandos

O pacote tem quatro comandos. No dia a dia, você vai usar dois: `manual:make`, para criar páginas, e `manual:build`, para verificar o manual. As mensagens são exibidas em inglês.

## Criar um manual

```bash
php artisan manual:init
```

Cria as primeiras páginas no idioma da aplicação. Se você já definiu mais de um idioma em [`languages`](../organize/languages.md), cria as páginas em cada um deles.

Arquivos existentes são preservados. Para restaurar os originais, use `--force`, que **sobrescreve o que você escreveu neles**:

```bash
php artisan manual:init --force
```

Para gerar esta documentação em vez das páginas iniciais, use `--reference`.

## Criar uma página

```bash
php artisan manual:make "notas/Emitir uma nota"
```

O que vem antes da última barra é a pasta, e o restante é o título. O comando cria o arquivo `notas/emitir-uma-nota.md` já com o título. Se o nome da pasta tiver um [número](../organize/sections.md#ordem-das-páginas), como `1.notas`, você não precisa digitá-lo. Também pode escrever a pasta como uma frase: `"Contas a pagar/…"` encontra `3.contas-a-pagar` ou, se ela ainda não existir, cria `contas-a-pagar`. Em um manual com [vários idiomas](../organize/languages.md), a tradução recebe o mesmo número do original.

Você pode definir as [configurações da página](../write/page-settings.md) no mesmo comando:

```bash
php artisan manual:make "notas/Emitir uma nota" --order=1 --key=notas.emitir --description="Do pedido até a nota chegar ao e-mail do cliente."
```

Opções disponíveis:

| Opção | O que faz | Exemplo |
|---|---|---|
| `--title=` | Usa um título diferente do nome informado | `--title="Emitir"` |
| `--description=` | Define a [descrição](../write/page-settings.md#descrição) | `--description="Do pedido à nota."` |
| `--order=` | Define a [posição no menu](../write/page-settings.md#posição-no-menu) | `--order=1` |
| `--slug=` | Altera a [parte final da URL](../organize/addresses.md#encurtar-a-url) | `--slug=nova` |
| `--url=` | Altera [todo o caminho da URL](../organize/addresses.md#mover-um-arquivo-sem-mudar-a-url). Não pode ser usada com `--slug` | `--url=ajuda/notas` |
| `--key=` | Define um [identificador fixo](../write/page-settings.md#identificador-fixo) | `--key=notas.emitir` |
| `--draft` | Cria a página como [rascunho](../write/page-settings.md#rascunho) | `--draft` |
| `--hidden` | [Oculta a página](../write/page-settings.md#ocultar-uma-página) | `--hidden` |
| `--language=` | Escolhe um dos idiomas de [`languages`](../organize/languages.md). Sem ela, usa o da aplicação | `--language=es` |
| `--force` | Sobrescreve a página, se ela já existir | `--force` |

Se as suas páginas seguem sempre a mesma estrutura, [altere o modelo](../style/screens.md#alterar-o-modelo-das-novas-páginas).

## Verificar o manual

```bash
php artisan manual:build
```

Lê todas as páginas, aponta os problemas e deixa tudo em cache. Rode antes de publicar e em cada [deploy](../publish/deploy.md).

Os problemas que tiram uma página do ar fazem o comando falhar, com código de saída diferente de zero:

- um valor inválido nas [configurações da página](../write/page-settings.md#erros-na-página);
- uma URL ou uma `key` usada por duas páginas;
- um `route()`, `doc()` ou `doc_public()` que não encontra o destino;
- um [`[!INCLUDE]`](../write/blocks.md#repetir-um-texto-em-várias-páginas) cujo arquivo não existe.

Os demais geram apenas avisos, porque a página continua abrindo:

- links para arquivos ou partes de páginas que não existem e links para [rascunhos](../write/page-settings.md#rascunho);
- links e imagens com espaços no endereço, que aparecem como texto, linhas de tabela com mais células que o cabeçalho e títulos, listas, tabelas ou negritos que aparecem como texto por falta de um espaço ou de uma linha;
- HTML e funções que sumiriam ou apareceriam como texto, e configurações fora do início do arquivo;
- imagens, vídeos e [arquivos para baixar](../write/files.md) que não existem ou cujo nome difere em maiúsculas e minúsculas;
- [versões para o tema escuro](../write/images.md#imagens-para-o-tema-escuro) que não existem ou que estão sem a versão clara;
- [blocos](../write/blocks.md), opções, valores e marcações de link que não existem, blocos que não foram fechados, `[!TAB]` fora de `[!TABS]`, itens de `[!CARDS]` sem link e nomes de blocos em português, como `[!ATENÇÃO]`;
- [vídeos](../write/images.md#vídeos) sem descrição, no meio de uma frase ou com o endereço de uma página do YouTube ou do Vimeo que não é a de um vídeo;
- marcações de outras ferramentas, como `[[Página]]`, `:::note` e `!!! note`, com o que escrever no lugar;
- arquivos que nunca apareceriam no manual, como `pagina.md.txt` e `pagina.markdown`;
- nomes errados nas [configurações da página](../write/page-settings.md), como `titel`, e campos que não têm efeito naquela página;
- [ícones](../write/page-settings.md#ícone-ou-imagem-do-cartão) e [middlewares](../connect/access.md) que não existem;
- um [endereço antigo](../organize/addresses.md) que já é de outra página;
- [abas](../write/markdown.md#código-em-abas) com o mesmo nome no mesmo grupo e [linhas destacadas](../write/markdown.md) que o código não tem;
- [cores de seção](../organize/sections.md#ícone-e-cor-da-seção) inválidas ou em hex sem aspas;
- valores que não existem no `config/manual.php`, como `'header' => 'top'` ou o nome de um middleware ou de uma view que a aplicação não tem;
- páginas que ainda têm o texto que o `manual:make` põe em uma página nova, a menos que sejam rascunhos;
- páginas sem tradução (que não contam como aviso no `--strict`) e pastas de idioma com o nome errado, em manuais com vários idiomas.

Com `APP_DEBUG` ativo, os avisos de cada página também aparecem no topo dela, enquanto você escreve, menos o do texto de página nova.

Para que os avisos também façam o comando falhar, use `--strict`:

```bash
php artisan manual:build --strict
```

### Abrir um aviso no editor

No seu computador, com `APP_ENV=local`, o nome do arquivo ao lado de cada aviso da página abre o arquivo no VS Code, já na linha certa. Para usar outro editor, informe-o no `.env`:

```env
MANUAL_EDITOR=phpstorm
```

Os nomes são `vscode`, `vscode-insiders`, `vscodium`, `cursor`, `windsurf`, `antigravity`, `kiro`, `trae`, `zed`, `phpstorm`, `idea`, `sublime`, `textmate` e `nova`. Para qualquer outro, escreva o endereço dele, como `meueditor://open?file={file}&line={line}`. Se você já definiu `editor` em `config/app.php`, o manual usa o mesmo.

Em outros ambientes com `APP_DEBUG` ativo, o arquivo abre no endereço de [`edit_url`](../connect/links.md#botão-editar-esta-página).

## Limpar o cache

```bash
php artisan manual:clear
```

Remove o cache do manual, incluindo o de versões antigas, e nada mais. Raramente é necessário, porque as mudanças nos arquivos são detectadas automaticamente. Veja [Quando limpar o cache](../publish/cache.md#quando-limpar-o-cache).

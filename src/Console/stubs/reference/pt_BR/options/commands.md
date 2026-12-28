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

O que vem antes da última barra é a pasta, e o restante é o título. O comando cria o arquivo `notas/emitir-uma-nota.md` já com o título. Se o nome da pasta tiver um [número](../organize/sections.md#ordem-das-páginas), como `1.notas`, você não precisa digitá-lo. Também pode escrever a pasta como uma frase: `"Contas a pagar/…"` encontra `3.contas-a-pagar` ou, se ela ainda não existir, cria `contas-a-pagar`. Em um manual com [vários idiomas](../organize/languages.md), o comando cria a página no idioma da aplicação. Use `--language` para [escolher outro ou criar em todos](../organize/languages.md#3-traduza-a-primeira-página). A tradução recebe o mesmo número do original.

Você pode definir as [configurações da página](../write/page-settings.md) no mesmo comando:

```bash
php artisan manual:make "notas/Emitir uma nota" --order=1 --key=notas.emitir --description="Do pedido até a nota chegar ao e-mail do cliente."
```

Com os atalhos, o mesmo comando fica menor. Depois de um atalho, o valor vem com um espaço no lugar do `=`:

```bash
php artisan manual:make "notas/Emitir uma nota" -o 1 -k notas.emitir -d "Do pedido até a nota chegar ao e-mail do cliente."
```

Opções disponíveis:

| Opção | Atalho | O que faz | Exemplo |
|---|---|---|---|
| `--title=` | `-t` | Usa um título diferente do nome informado | `--title="Emitir"` |
| `--description=` | `-d` | Define a [descrição](../write/page-settings.md#descrição) | `--description="Do pedido à nota."` |
| `--order=` | `-o` | Define a [posição no menu](../write/page-settings.md#posição-no-menu) | `--order=1` |
| `--slug=` | `-s` | Altera a [parte final da URL](../organize/addresses.md#encurtar-a-url) | `--slug=nova` |
| `--url=` | `-u` | Altera [todo o caminho da URL](../organize/addresses.md#mover-um-arquivo-sem-mudar-a-url). Não pode ser usada com `--slug` | `--url=ajuda/notas` |
| `--key=` | `-k` | Define um [identificador fixo](../write/page-settings.md#identificador-fixo) | `--key=notas.emitir` |
| `--draft` | `-D` | Cria a página como [rascunho](../write/page-settings.md#rascunho) | `--draft` |
| `--hidden` | `-H` | [Oculta a página](../write/page-settings.md#ocultar-uma-página) | `--hidden` |
| `--language=` | `-l` | Escolhe um dos idiomas de [`languages`](../organize/languages.md). Com `all`, cria a página em todos. Sem a opção, usa o da aplicação | `--language=all` |
| `--force` | `-f` | Sobrescreve a página, se ela já existir | `--force` |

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

Os demais geram apenas avisos, porque a página continua abrindo. Cada um diz o arquivo e, quando possível, a linha e a correção:

- links, imagens, vídeos e arquivos que não existem;
- blocos, ícones e configurações com o nome ou o valor errado;
- marcações incompletas, como um bloco sem fechamento;
- páginas que ainda têm o texto inicial do `manual:make`;
- arquivos usados só em páginas restritas, mas [abertos para todos](../connect/access.md#restringir-arquivos-imagens-e-vídeos);
- páginas sem tradução, que não contam no `--strict`.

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

Remove só o cache do manual. Raramente é necessário. Veja [Quando limpar o cache](../publish/cache.md#quando-limpar-o-cache).

---
description: Monte a página inicial e use cartões, botões e outros elementos em qualquer página.
order: 4
icon: layout-template
---

# Blocos prontos

Os blocos acrescentam elementos que o Markdown não tem, como cartões, botões e uma abertura de página. A maioria começa com `[!NOME]` e termina com `[/NOME]`:

```md
## Leia também
[!CARDS columns=2]
- [Imagens](images.md)
- [!ICON github] [Projeto no GitHub](https://github.com/) Relate um problema.
[/CARDS]
```

## Leia também
[!CARDS columns=2]
- [Imagens](images.md)
- [!ICON github] [Projeto no GitHub](https://github.com/) Relate um problema.
[/CARDS]

Os blocos funcionam em qualquer página e aparecem na ordem em que você os escreve. Você pode repetir blocos e misturá-los com texto à vontade.

## Sintaxe

São só três regras:

- **Blocos com conteúdo** têm abertura e fechamento, cada um em sua linha: `[!CARDS]` e `[/CARDS]`.
- **Blocos sem conteúdo** ocupam uma linha só, como `[!CONTINUE]` e `[!CARDS from=sections]`.
- **Marcações de link** vêm antes do link e valem só para ele, como `[!BUTTON]` e `[!ICON github]`.

As opções vão dentro dos colchetes, como em `[!CARDS columns=2]`. Se o valor tiver espaços, use aspas duplas. Para aspas dentro do valor, use as curvas: `title="O frete “grátis” é grátis?"`. Se você errar um nome ou esquecer de fechar um bloco, e `APP_DEBUG` estiver ativo, um aviso no topo da página mostra a linha e, quando possível, a correção.

## Abertura da página

O bloco `[!HERO]` cria uma área de destaque no início da página, com o primeiro parágrafo em tamanho maior. O que estiver dentro de `[!ASIDE]` vai para a coluna ao lado, e o restante fica na coluna do texto:

```md
[!HERO]
# Como podemos ajudar?

Encontre o passo a passo de cada tarefa.

[!BUTTON] [Começar](../create/installation.md)
[!BUTTON outline] [Ver os links](links.md)

[!ASIDE]
![Tela do manual](@image/pagina-inicial.webp)
[/ASIDE]
[/HERO]
```

[!HERO]
## Como podemos ajudar?

Encontre o passo a passo de cada tarefa.

[!BUTTON] [Começar](../create/installation.md)
[!BUTTON outline] [Ver os links](links.md)

[!ASIDE]
![Tela do manual](@image/pagina-inicial.webp)
[/ASIDE]
[/HERO]

O `[!ASIDE]` pode ter uma imagem, código em abas ou texto. Sem ele, a abertura fica com uma coluna só. Para colocá-lo à esquerda, escreva-o antes do título. No celular, as colunas ficam empilhadas, na ordem do arquivo.

## Botões

Coloque `[!BUTTON]` antes de um link para transformá-lo em botão. Botões em linhas seguidas ficam lado a lado:

```md
[!BUTTON] [Instalar](../create/installation.md)
[!BUTTON outline] [Seguir o tutorial](../create/first-manual.md)
```

[!BUTTON] [Instalar](../create/installation.md)
[!BUTTON outline] [Seguir o tutorial](../create/first-manual.md)

## Respostas que abrem e fecham

O bloco `[!DETAILS]` mostra só o título. O conteúdo aparece quando o leitor clica, o que é bom para perguntas frequentes e detalhes que nem todos precisam ler:

```md
[!DETAILS title="O cliente não recebeu a nota"]
Peça para ele verificar a caixa de spam. Se não estiver lá, [envie de novo](links.md).
[/DETAILS]

[!DETAILS title="O valor está errado"]
Cancele a nota e emita outra. O valor não pode ser corrigido depois da emissão.
[/DETAILS]
```

[!DETAILS title="O cliente não recebeu a nota"]
Peça para ele verificar a caixa de spam. Se não estiver lá, [envie de novo](links.md).
[/DETAILS]

[!DETAILS title="O valor está errado"]
Cancele a nota e emita outra. O valor não pode ser corrigido depois da emissão.
[/DETAILS]

A busca encontra o que está dentro, e um link para um título escondido já abre o bloco. Na impressão, tudo aparece aberto.

## Conteúdo em abas

Quando as instruções mudam conforme o sistema, o plano ou o perfil de quem lê, coloque cada versão em uma aba:

```md
[!TABS]
[!TAB title="Windows"]
1. Abra o instalador que você baixou.
2. Clique em **Avançar** até o fim.
[/TAB]
[!TAB title="macOS"]
Arraste o aplicativo para a pasta **Aplicativos**.
[/TAB]
[/TABS]
```

[!TABS]
[!TAB title="Windows"]
1. Abra o instalador que você baixou.
2. Clique em **Avançar** até o fim.
[/TAB]
[!TAB title="macOS"]
Arraste o aplicativo para a pasta **Aplicativos**.
[/TAB]
[/TABS]

A escolha do leitor vale para todos os grupos com uma aba de mesmo nome, também nas outras páginas. Se cada aba tem apenas um código, use [`tab` no próprio bloco de código](markdown.md#código-em-abas), que é mais curto.

## Vídeos

Informe a URL do vídeo e um título que diga o que ele mostra:

```md
[!VIDEO url="https://www.youtube.com/watch?v=…" title="Como emitir uma nota"]
```

Funciona com vídeos do YouTube, do Vimeo e com arquivos `.mp4`, `.webm`, `.ogv`, `.mov` e `.m4v`. Coloque os seus arquivos na pasta [`_files`](links.md#arquivos-para-baixar) e use `url="@file/emitir.mp4"`, ou use o caminho de um arquivo da pasta `public`, como `/videos/emitir.mp4`. Os vídeos do YouTube são carregados pelo endereço sem cookies.

[!NOTE]
Se a sua aplicação define uma *Content Security Policy*, libere `https://www.youtube-nocookie.com` e `https://player.vimeo.com` em `frame-src`.
[/NOTE]

## Repetir um texto em várias páginas

Para não copiar o mesmo aviso em dez páginas, salve-o uma vez na pasta `_includes` do manual, por exemplo em `docs/manual/_includes/backup.md`:

```md
[!WARNING]
Faça um backup antes de continuar.
[/WARNING]
```

E use o `[!INCLUDE]` onde ele deve aparecer:

```md
[!INCLUDE file="backup.md"]
```

O texto entra na página como se tivesse sido escrito ali, com títulos, blocos e busca. Por isso, os links dele partem da página que o inclui. Para que funcionem em qualquer pasta, comece o caminho com `/`, como em `/notas/index.md`.

Se o arquivo não existir, a página fica fora do ar até você corrigir o nome. Os arquivos dessa pasta não viram páginas. Em manuais com [vários idiomas](../organize/languages.md), cada idioma pode ter a sua pasta `_includes`. O que não estiver nela é procurado na pasta `_includes` da raiz, que vale para todos.

## Imagem no cartão

Para mostrar uma imagem no lugar do ícone, escreva-a antes do link:

```md
[!CARDS]
- ![](@image/loja.webp) [Loja](https://example.com) Veja os planos.
[/CARDS]
```

## Cartões automáticos

Com `from=sections`, o bloco cria um cartão para cada seção do menu, sem que você precise escrever a lista:

```md
[!CARDS from=sections columns=2 only="write,publish"]
```

[!CARDS from=sections columns=2 only="write,publish"]

O nome, a descrição, o ícone e a cor de cada cartão vêm do `index.md` da seção, e a ordem é a mesma do menu:

```yaml
---
title: Notas fiscais
description: Emita, cancele e consulte notas.
icon: receipt
color: teal
order: 1
---
```

Sem `only`, todas as seções aparecem. Para deixar uma de fora, use `except=notas`. Na página de uma seção, `from=pages` mostra as páginas dela.

## Montar a página inicial

A página inicial é o `index.md` da raiz. Com `layout: home`, ela ocupa a largura toda e não mostra o sumário:

```md
---
title: Central de ajuda
layout: home
---

[!HERO align=center]
# Como podemos ajudar?

Encontre o passo a passo de cada tarefa.
[/HERO]

[!CONTINUE]

## O que você quer fazer?
[!CARDS from=sections]

## Não encontrou o que procurava?

Fale com o suporte.
```

Sem `layout: home`, o `index.md` é exibido como uma página comum.

## Todos os blocos

| Bloco | O que mostra | Opções |
|---|---|---|
| `[!HERO]` | Área de destaque no início da página | `align=center` |
| `[!ASIDE]` | Coluna ao lado do texto, dentro do `[!HERO]` | Nenhuma |
| `[!CARDS]` | Cartões com os links da lista | `columns`, `icons`, `descriptions` |
| `[!CARDS from=sections]` | Um cartão para cada seção | As de `[!CARDS]`, `only`, `except` |
| `[!CARDS from=pages]` | Um cartão para cada página da mesma seção | As de `[!CARDS]` |
| `[!CARDS from=recent]` | As páginas com a data `updated` mais recente, ou `published` na falta dela. Mostra 3, se você não definir `limit` | As de `[!CARDS]`, `limit` |
| `[!CONTINUE]` | A última página que o leitor abriu | `title`, `icons`, `descriptions` |
| `[!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]` | [Avisos](markdown.md#avisos) | `title` |
| `[!DETAILS]` | Um título que [abre e fecha](#respostas-que-abrem-e-fecham) o conteúdo | `title` |
| `[!TABS]` e `[!TAB]` | [Conteúdo em abas](#conteúdo-em-abas) | `title`, no `[!TAB]` |
| `[!VIDEO]` | Um [vídeo](#vídeos) | `url`, `title` |
| `[!INCLUDE]` | O [texto de outro arquivo](#repetir-um-texto-em-várias-páginas) | `file` |

Para ocultar os ícones ou as descrições dos cartões, use `icons=false` ou `descriptions=false`.

## Criar um bloco

Você pode criar os seus próprios blocos com uma view Blade. Para ter um bloco `[!CONTATO]`, crie o arquivo `resources/views/vendor/manual/blocks/contato.blade.php`. A view recebe o texto já formatado em `$content` e as opções em `$options`:

```blade
<div class="contato">
    <h2>{{ $options['title'] ?? 'Contato' }}</h2>
    {{ $content }}
</div>
```

Para alterar um bloco do pacote, crie um arquivo com o nome dele, como `cards.blade.php`. Depois de criar ou editar a view de um bloco, rode [`manual:clear`](../publish/cache.md#quando-limpar-o-cache).

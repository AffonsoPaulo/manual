---
description: Mostre as telas do sistema com imagens e vídeos, legendas, zoom e versões para o tema escuro.
order: 3
icon: image
---

# Imagens e vídeos

Uma captura de tela costuma explicar melhor do que um parágrafo inteiro, e um vídeo curto mostra o que uma imagem parada não consegue. Os exemplos desta página usam telas deste próprio manual.

## Adicionar uma imagem

Salve o arquivo na pasta `_images`, na raiz do manual. Se quiser, crie subpastas:

```
docs/manual/
└── _images/
    ├── busca.webp
    ├── configuracao.webp
    ├── pagina-inicial.webp
    └── icones/
        └── engrenagem.svg
```

Depois, use `@image/` seguido do caminho dentro dessa pasta. Funciona em qualquer página e também no [logo](../style/appearance.md#logo) e nos [ícones das redes sociais](../style/layout.md#redes-sociais):

```md
![Página inicial do manual, com o menu à esquerda e os cartões das seções](@image/pagina-inicial.webp)
```

![Página inicial do manual, com o menu à esquerda e os cartões das seções](@image/pagina-inicial.webp)

O texto entre colchetes é a descrição da imagem. Ele é lido pelos leitores de tela e aparece se a imagem não carregar, então descreva o que importa nela, e não apenas "captura de tela".

`@images/` também funciona. Caminhos relativos, como `../_images/busca.webp`, são aceitos e têm a vantagem de aparecer no editor e no GitHub, mas quebram se a página mudar de pasta.

[!TIP]
Se o nome do arquivo tiver espaços, coloque o caminho entre `<` e `>`: `![Busca](<@image/janela de busca.webp>)`.
[/TIP]

## Legenda

Escreva a legenda entre aspas, depois do caminho:

```md
![Janela de busca com os resultados para "imagem"](@image/busca.webp "Para abrir a busca, pressione Ctrl + K")
```

![Janela de busca com os resultados para "imagem"](@image/busca.webp "Para abrir a busca, pressione Ctrl + K")

A legenda aparece abaixo da imagem. Isso só vale para imagens que estão sozinhas no parágrafo.

## Ícones no meio do texto

Uma imagem escrita dentro de uma frase acompanha o texto. É útil para mostrar o ícone em que o usuário deve clicar:

```md
Clique em ![engrenagem](@image/icones/engrenagem.svg) para mudar o tamanho do texto.
```

Clique em ![engrenagem](@image/icones/engrenagem.svg) para mudar o tamanho do texto.

## Zoom

Se a imagem é grande e tem detalhes importantes, transforme-a em um link para ela mesma. Ao clicar, o leitor vê a imagem ampliada:

```md
[![Página de configuração, com as tabelas de opções](@image/configuracao.webp "Clique para ampliar")](@image/configuracao.webp)
```

[![Página de configuração, com as tabelas de opções](@image/configuracao.webp "Clique para ampliar")](@image/configuracao.webp)

## Imagens para o tema escuro

Uma captura clara chama atenção demais em uma página escura. Para usar outra imagem no tema escuro, salve-a na mesma pasta, com o mesmo nome e `.dark` antes da extensão:

```
docs/manual/
└── _images/
    ├── pagina-inicial.webp          tema claro
    └── pagina-inicial.dark.webp     tema escuro
```

Na página, nada muda. Continue escrevendo o nome da imagem clara:

```md
![Página inicial do manual](@image/pagina-inicial.webp)
```

![Página inicial do manual](@image/pagina-inicial.webp)

Clique no botão de tema, no topo da página, e veja a imagem mudar junto. Sem a versão escura, a mesma imagem aparece nos dois temas.

O recurso também vale para ícones no meio do texto, imagens com zoom e [imagens dos cartões](page-settings.md#ícone-ou-imagem-do-cartão). Na impressão, é usada sempre a versão clara.

[!TIP]
Você não precisa de duas versões de tudo. Priorize as capturas de tela e os desenhos com traço escuro e fundo transparente, que somem no tema escuro. Fotos funcionam bem nos dois.
[/TIP]

### Imagens de outro site ou com outro nome

Quando a imagem está em outro site, o manual não tem como saber se existe uma versão escura. Nesse caso, indique-a depois de `#dark=`:

```md
![Painel de vendas](https://cdn.exemplo.com/painel.png#dark=painel.dark.png "Vendas do mês")
```

O caminho parte da pasta da imagem clara. Se a escura estiver em outro lugar, escreva o endereço completo:

```md
![Painel de vendas](https://cdn.exemplo.com/painel.png#dark=https://outro.exemplo.com/escuro.png)
```

O `#dark=` também funciona com `@image/`, para quando a versão escura tem outro nome ou está em outra pasta. Ele tem prioridade sobre o arquivo `.dark`. No GitHub e no editor, aparece a imagem clara.

## Vídeos

Um vídeo é escrito como uma imagem, com descrição e legenda. A diferença é a pasta: salve-o em `_files`, na raiz do manual, e comece o caminho com `@file/`:

```md
![Como encontrar uma página pela busca](@file/como-buscar.mp4 "Pressione Ctrl + K e digite")
```

![Como encontrar uma página pela busca](@file/como-buscar.mp4 "Pressione Ctrl + K e digite")

Deixe o vídeo sozinho no parágrafo, com uma linha em branco antes e depois. No meio de uma frase, ele vira um link. A legenda é opcional, mas a descrição não: é ela que diz o que o vídeo mostra para quem usa leitor de tela. São aceitos arquivos `.mp4`, `.webm`, `.ogv`, `.mov` e `.m4v`. O `.mp4` é o que funciona em mais navegadores.

[!TIP]
Grave uma tarefa por vídeo, com menos de um minuto, e escreva os passos no texto também. Quem está com pressa prefere ler, e a busca só encontra o que está escrito.
[/TIP]

### YouTube e Vimeo

Cole o endereço do vídeo, o mesmo da barra do navegador:

```md
![Como emitir uma nota](https://www.youtube.com/watch?v=…)
```

Para começar em um ponto do vídeo do YouTube, acrescente o tempo ao endereço, como em `&t=1m30s`. Os vídeos do YouTube são carregados pelo endereço sem cookies.

[!NOTE]
Se a sua aplicação define uma *Content Security Policy*, libere `https://www.youtube-nocookie.com` e `https://player.vimeo.com` em `frame-src`.
[/NOTE]

### Vídeos de outros lugares

Também funcionam o endereço completo de um arquivo de vídeo em outro site e o caminho de um arquivo da pasta `public` da aplicação, como `/videos/emitir.mp4`. Vídeos grandes ficam melhor fora do repositório, em um desses lugares ou no YouTube e no Vimeo.

## Formatos de imagem aceitos

O manual aceita `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` e `ico`. Para restringir os formatos, altere a [lista de extensões](../options/configuration.md#imagens).

Só os arquivos das pastas `_images` e [`_files`](files.md) são servidos. O restante da pasta do manual não fica exposto. Imagens de outros sites (`https://…`), caminhos absolutos (`/logo.png`) e URLs `data:` são mantidos como você escreveu.

As imagens seguem as mesmas regras de acesso das páginas: se o manual é restrito, elas também são. Antes de entregar um arquivo, o pacote verifica se ele está mesmo na pasta de imagens, inclusive quando há links simbólicos, e se o conteúdo é de fato uma imagem. Arquivos SVG abertos diretamente são baixados em vez de exibidos, porque podem conter scripts.

## Encontrar imagens e vídeos que faltam

O `manual:build` avisa quando uma página usa uma imagem ou um vídeo que não existe:

```
write/images.md: missing image in line 14: @image/Busca.webp. Did you mean "@image/busca.webp"?
```

Ele também avisa se a imagem indicada em `#dark=` não existir na pasta do manual ou se houver um arquivo `.dark` sem a versão clara. Imagens de outros sites não são verificadas.

[!WARNING]
Atenção às maiúsculas e minúsculas. No Windows, `Login.PNG` e `login.png` são o mesmo arquivo. No Linux, sistema da maioria dos servidores, não. O `manual:build` aponta essa diferença antes que ela chegue à produção.
[/WARNING]

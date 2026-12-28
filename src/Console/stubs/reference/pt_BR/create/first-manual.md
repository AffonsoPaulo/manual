---
title: Seu primeiro manual
description: Monte o manual de um sistema de cobrança, da página inicial à conferência antes de publicar.
order: 2
key: create.first-manual
---

# Seu primeiro manual

Neste tutorial, você vai escrever o manual de um sistema de cobrança imaginário. No fim, ele terá uma página inicial e uma seção com duas páginas, ligadas entre si e à aplicação. Se o seu sistema é outro, troque os nomes e siga os mesmos passos.

Você precisa do pacote [instalado](installation.md) e do endereço `/manual` aberto no navegador. A cada passo, salve e recarregue para ver o resultado.

## 1. Escreva a página inicial

A página inicial é a primeira que as pessoas veem. Diga para quem é o manual e por onde começar. Abra `docs/manual/index.md` e troque o conteúdo por este:

```md
---
description: Como emitir, enviar e cancelar notas.
---

# Manual de cobrança

Para a equipe financeira. Se é a sua primeira vez aqui, comece por [Emitir uma nota](notas/emitir-uma-nota.md).
```

O bloco entre as linhas `---` guarda informações sobre a página. A `description` aparece logo abaixo do título e também nos resultados da busca.

Recarregue o manual. O link para *Emitir uma nota* está sublinhado em vermelho, porque essa página ainda não existe. É um aviso para você, que só aparece enquanto `APP_DEBUG` está ligado.

## 2. Crie a página que falta

Você pode criar o arquivo à mão ou pedir ao pacote:

```bash
php artisan manual:make "notas/Emitir uma nota"
```

O comando transforma o título em um nome de arquivo e responde com o endereço da página:

```
Manual document created: /app/docs/manual/notas/emitir-uma-nota.md
See it at http://localhost/manual/notas/emitir-uma-nota
```

A pasta `notas` virou uma seção no menu. Agora abra o arquivo e escreva a página:

```md
---
description: Do pedido à nota na caixa de entrada do cliente.
---

# Emitir uma nota

1. Abra **Pedidos** e escolha o pedido.
2. Selecione **Emitir nota**.
3. Confira o total e confirme.

> [!WARNING]
> Uma nota emitida não pode ser editada. Se algo estiver errado, [cancele](cancelar-uma-nota.md) e emita outra.

## Quando o botão está desativado

O pedido está sem o documento do cliente. Inclua no cadastro e tente de novo.
```

A citação que começa com `[!WARNING]` vira uma caixa de atenção, difícil de passar despercebida. Existem [outros quatro tipos](../write/markdown.md#destacar-um-aviso).

## 3. Crie a segunda página

O aviso que você escreveu aponta para uma página de cancelamento, então crie-a também:

```bash
php artisan manual:make "notas/Cancelar uma nota"
```

```md
---
description: O que acontece com a nota e com o pagamento.
---

# Cancelar uma nota

Você pode cancelar uma nota até 24 horas depois de [emitir](emitir-uma-nota.md).
```

Recarregue: os links em vermelho sumiram, e as duas páginas têm links de *Anterior* e *Próxima* no pé.

## 4. Coloque as páginas em ordem

O menu segue a ordem alfabética, e por isso *Cancelar* aparece antes de *Emitir*. Para quem está aprendendo, o contrário faz mais sentido. Renomeie os arquivos, começando com um número e um ponto:

```
docs/manual
├── index.md
└── notas/
    ├── 1.emitir-uma-nota.md
    └── 2.cancelar-uma-nota.md
```

*Emitir* agora vem primeiro. Os números não aparecem no menu nem nos endereços, e os links que você já escreveu continuam funcionando.

## 5. Dê uma página à seção

Até aqui, "Notas" só abre e fecha no menu. Para que tenha uma página própria, crie `docs/manual/notas/index.md` só com um título:

```md
# Notas
```

Selecione "Notas" no menu. A página lista as outras duas, cada uma com a sua descrição, e vai se atualizar quando você criar mais.

## 6. Leve as pessoas da aplicação ao manual

A ajuda é mais útil no lugar onde surge a dúvida. Na view Blade da tela de pedidos, crie um link para a página que a explica:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}">Precisa de ajuda?</a>
```

O caminho contrário também é possível: uma página do manual pode [levar a uma tela da aplicação](../write/links.md#levar-a-uma-tela-da-aplicação).

## 7. Confira tudo antes de publicar

Por fim, peça ao pacote para conferir o manual inteiro:

```bash
php artisan manual:build
```

```
Manual build complete: 6 documents scanned, 6 visible, 6 cached pages, 6 search documents.
```

São as suas quatro páginas e as duas da pasta `guia`, que veio com a instalação. Se houvesse um link quebrado ou uma imagem faltando, o comando diria em qual arquivo.

A pasta `guia` tem exemplos de Markdown para copiar. Deixe-a enquanto aprende e apague quando não precisar mais.

## Para onde ir agora

Você já sabe criar, ligar, ordenar e conferir páginas. O que vem depois depende do que o seu manual precisa:

- Para mostrar as telas do sistema, inclua [imagens](../write/images.md).
- Quando as páginas forem muitas, veja como [organizar as seções](../organize/sections.md).
- Para usar o logo e as cores da sua marca, vá para [Cores, letras e logo](../style/appearance.md).
- Para colocar no ar, siga [Publicar](../publish/deploy.md).

---
title: Manual
description: Transforme uma pasta de arquivos Markdown em um site de documentação dentro da sua aplicação Laravel.
order: 0
key: home
---

# Manual

Com este pacote, a documentação mora junto do código. Você escreve arquivos Markdown em uma pasta da aplicação, e eles viram um site com menu, busca, tema claro e escuro e links entre as páginas.

Por exemplo, crie o arquivo `docs/manual/notas/emitir-uma-nota.md`:

```md
# Emitir uma nota

Abra **Pedidos**, escolha o pedido e selecione **Emitir nota**.
```

Salve, e a página já está em `/manual/notas/emitir-uma-nota`, dentro da seção "Notas" do menu e disponível na busca. Você não registra rotas, não compila nada e não mantém uma lista de páginas.

## Por onde começar

Se o pacote ainda não está instalado, vá para [Instalação](create/installation.md). Leva um comando e poucos minutos.

Depois, siga [Seu primeiro manual](create/first-manual.md). Você vai montar um manual pequeno, mas completo, e passar por quase tudo o que o pacote faz.

A partir daí, as seções acompanham a vida de um manual, na ordem em que você costuma precisar delas:

1. **[Escrever as páginas](write/index.md)**: formatar o texto, criar links e incluir imagens.
2. **[Organizar o conteúdo](organize/index.md)**: agrupar as páginas em seções, escolher endereços e oferecer mais de um idioma.
3. **[Deixar com a sua cara](style/index.md)**: usar suas cores, seu logo e suas palavras.
4. **[Ligar à aplicação](connect/index.md)**: decidir quem pode ler e levar as pessoas de uma tela para a explicação dela.
5. **[Publicar e manter](publish/index.md)**: colocar no ar com segurança e resolver problemas.

Você pode ler do começo ao fim, com os links no pé de cada página. Se já conhece o pacote e só quer lembrar o nome de uma opção, vá direto para [Todas as opções](options/index.md).

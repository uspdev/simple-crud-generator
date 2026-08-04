## Simple CRUD Generator (`uspdev/simple-crud-generator`)

Pacote Laravel para automação e padronização da geração de estruturas CRUD (Model, Migration, Controller, Views Blade com tema USP, FormRequest, Rotas e Testes Dusk) seguindo as convenções da **USP Dev**.

---

## Requisitos

Antes de instalar esse projeto você deve ter funcionando na sua aplicação:

- uspdev/senhaunica-socialite
- uspdev/laravel-usp-theme
- laravel/dusk

Você pode incluir o pacote localmente no seu projeto ou via Composer.

### Instalação local (desenvolvimento)

Adicione o repositório no `composer.json` da sua aplicação:

```bash
composer req uspdev/simple-crud-generator --dev
```

Exemplo de uso:

```bash
php artisan scg
Nome do Model: Livro
Campos separados por vírgula: titulo, autor, ano
```

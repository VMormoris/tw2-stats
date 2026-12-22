<!-- Copy of Laravel's page for missing pages, which has none of the site's layout or styles -->
<template>
<div class="missing" role="main">
    <div class="content">
        <div class="message">
            <h1>404</h1>
            <div>Not Found</div>
        </div>
    </div>
</div>
</template>

<style scoped>
.missing
{
    display: flex;
    justify-content: center;
    min-height: 100vh;
    font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
    font-size: 1.125rem;
    line-height: 1.5;
    color: black;
    background-color: white;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.content { margin: 0 auto; }

.message
{
    display: flex;
    align-items: center;
    padding-top: 2rem;
}

h1
{
    margin: 0.67em 0;
    padding: 0 1rem;
    font-size: inherit;
    font-weight: bold;
    line-height: inherit;
    border-right: 1px solid #cbd5e0;
}

.message div { margin-left: 1rem; }

@media (min-width: 640px)
{
    .missing { align-items: center; }
    .content { padding: 0 1.5rem; }
    .message { padding-top: 0; }
}

@media (min-width: 1024px)
{
    .content { padding: 0 2rem; }
}
</style>

<?php

namespace IcemanFx\BeTools\Tree;

use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Core;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Security\User;

/**
 * Kategorien und Artikel, die der Benutzer sehen darf, mit den erlaubten Aktionen. Die Namen gehen unverändert als
 * JSON an den Baum; der gibt sie nur als Text aus.
 */
final class TreeData
{
    private readonly User $user;
    /** @var array<int, true> Artikel mit unveröffentlichten Änderungen; nur sie haben eine eigene Arbeitsversion zum Ansehen */
    private readonly array $changed;

    public function __construct(private readonly int $languageId)
    {
        $this->user = Core::requireUser();
        $this->changed = true === Core::getConfig('article_work_version', false)
            ? array_fill_keys(array_column(ArticleRevision::findChanged($this->languageId), 'articleId'), true)
            : [];
    }

    /** @return list<array<string, mixed>> */
    public function nodes(): array
    {
        $perm = $this->user->getComplexPerm('structure');
        $mounted = $perm->hasMountpoints();
        $nodes = [];
        foreach ($mounted ? $perm->getMountpointCategories() : Category::getRootCategories(false, $this->languageId) as $category) {
            // Mountpoints kommen ohne Sprache
            $category = $mounted ? Category::get($category->id, $this->languageId) : $category;
            if ($category) {
                array_push($nodes, ...$this->category($category));
            }
        }
        if (!$mounted && $perm->hasCategoryPerm(0)) {
            foreach (Article::getRootArticles(false, $this->languageId) as $article) {
                $nodes[] = $this->article($article, 0);
            }
        }

        return $nodes;
    }

    /** @return list<array<string, mixed>> die Kategorie, oder ohne Recht darauf ihre erlaubten Unterkategorien */
    private function category(Category $category): array
    {
        $children = [];
        foreach ($category->getChildren() as $child) {
            array_push($children, ...$this->category($child));
        }
        if (!$this->user->getComplexPerm('structure')->hasCategoryPerm($category->id)) {
            return $children;
        }
        foreach ($category->getArticles() as $article) {
            $children[] = $this->article($article, $category->id);
        }

        return [[
            'key' => 'c' . $category->id,
            'title' => $category->name,
            'id' => $category->id,
            'parent' => (int) $category->parentId,
            'cat' => true,
            'sub' => [] !== $category->getChildren(),
            'online' => $category->isOnline(),
            'rights' => $this->rights([
                'add' => ['addCategory[]'], 'addArt' => ['addArticle[]'], 'edit' => ['editCategory[]'],
                'status' => ['publishCategory[]'], 'delete' => ['deleteCategory[]'],
            ]),
            'children' => $children,
        ]];
    }

    /** @return array<string, mixed> */
    private function article(Article $article, int $categoryId): array
    {
        $node = [
            'key' => 'a' . $article->id,
            'title' => $article->name,
            'id' => $article->id,
            'parent' => $categoryId,
            'cat' => false,
            'online' => $article->isOnline(),
            'start' => $article->isStartArticle(),
            'site' => Article::getSiteStartArticleId() === $article->id,
            'url' => Url::article($article->id, $this->languageId),
            'rights' => $this->rights([
                'edit' => ['editArticle[]'], 'status' => ['publishArticle[]'], 'delete' => ['deleteArticle[]'],
                'func' => ['copyContent[]', 'copyArticle[]', 'article2category[]', 'article2startarticle[]', 'moveArticle[]', 'moveCategory[]'],
            ]),
        ];
        if (isset($this->changed[$article->id])) {
            $node['preview'] = Url::article($article->id, $this->languageId, ['rex_version' => ArticleRevision::WORK]);
        }

        return $node;
    }

    /**
     * @param array<string, list<string>> $map Aktion => eines dieser Rechte genügt
     * @return list<string>
     */
    private function rights(array $map): array
    {
        $rights = [];
        foreach ($map as $action => $perms) {
            foreach ($perms as $perm) {
                if ($this->user->admin || $this->user->hasPerm($perm)) {
                    $rights[] = $action;
                    break;
                }
            }
        }

        return $rights;
    }
}

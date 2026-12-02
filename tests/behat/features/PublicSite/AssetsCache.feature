Feature: Site Public - Mise en cache des assets

  # Le nom des fichiers publiés par AssetMapper contient un hash de leur contenu.
  @reloadDbWithTestData
  Scenario: Un asset versionné est mis en cache sans limite
    When I go to "/dist/fonts/glegoo-latin-400-normal-P5HlPE0.woff2"
    Then the response status code should be 200
    And the response header "Cache-Control" should equal "public, max-age=31536000, immutable"

  Scenario: Un asset introuvable n'est pas mis en cache
    When I go to "/dist/n-existe-pas-abc1234.js"
    Then the response status code should be 404
    And the response header "Cache-Control" should match "#max-age=0#"

Feature: Éditeur Markdown EasyMDE (JavaScript)

  @reloadDbWithTestData
  @javascript
  Scenario: Les champs .easymde de l'administration sont remplacés par l'éditeur
    Given I am logged in as admin and on the Administration
    When I am on "/admin/talk/add"
    Then I should see 2 ".EasyMDEContainer .editor-toolbar" elements

  @reloadDbWithTestData
  @javascript
  Scenario: Le résumé d'une proposition au CFP utilise l'éditeur
    Given I am on "/event/forum/cfp"
    And I follow "Connect as agallou"
    When I am on "/event/forum/cfp/propose"
    Then I should see 1 ".EasyMDEContainer .editor-toolbar" elements

  @reloadDbWithTestData
  @javascript
  Scenario: Une question ajoutée à une interview utilise l'éditeur
    Given I am logged in as admin and on the Administration
    When I am on "/admin/event/interviews/add"
    Then I should see 1 ".EasyMDEContainer .editor-toolbar" elements
    When I follow "Ajouter une question"
    Then I should see 2 ".EasyMDEContainer .editor-toolbar" elements

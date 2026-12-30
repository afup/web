Feature: Site Public - Home

  @reloadDbWithTestData
  Scenario: On voit bien toute la page, même le footer
    Given the current date is "2026-01-01"
    And I am on the homepage
    Then I should see "© AFUP 2000-2026"

  @reloadDbWithTestData
  Scenario: Sur la home on a bien un lien vers le dernier article affiché
    Given the current date is "2026-01-01"
    And I am on the homepage

    # Article à la une
    Then I should see "Un article en Markdown"
    And I should see "30 octobre 2025"
    And I should see "Un peu de text avec de la mise en forme"

    # Article dans la liste
    Then I should see "Les vidéos des talks du Forum PHP 2018 sont disponibles"
    And I should see "14/11"
    And I should not see "venez nous voir en octobre au Forum PHP 2019 ou en mai à l'AFUP Day"

    # Affichage de la page de l'article à la une
    When I follow "Lire l'article complet"
    Then I should see "Un article en Markdown"
    And I should see "Lorem ipsum dolor sit amet"

  @reloadDbWithTestData
  Scenario: Affichage des derniers meetups
    Given the current date is "2025-11-01"
    And I am on the homepage
    Then I should see "Le super meetup"
    And I should see "Lyon"
    And I should see "08/11"

  @reloadDbWithTestData
  Scenario: La home est servie sur / avec une canonical vers /
    Given I am on "/"
    Then the response status code should be 200
    And the response should contain "<link rel=\"canonical\" href=\"https://apachephptest:80/\"/>"

  Scenario: L'ancienne URL /home redirige en 301 vers /
    Given I do not follow redirects
    When I am on "/home"
    Then the response status code should be 301
    And the response header "Location" should match "#^(https?://[^/]+)?/$#"

  @reloadDbWithTestData
  Scenario: Title, meta description et titre unique de la home
    Given the current date is "2026-01-01"
    And I am on the homepage
    Then the response should contain "<title>AFUP – Association française des utilisateurs de PHP</title>"
    And the page should have a meta description
    And the meta description should be "Association française des utilisateurs de PHP depuis 2000 : Forum PHP, AFUP Day, meetups en région, vidéos des conférences et veille technique."
    And I should see 1 "h1" elements
    And the "h1" element should contain "AFUP : Association Française"

  @reloadDbWithTestData
  Scenario: Les logos des sponsors annuels en cours sont affichés en bas de la home
    Given I am on the homepage
    Then I should see "Ils soutiennent l'AFUP"
    And I should see an "a[href='/profile/company/2-helios-aerospace'] img[alt='Helios Aerospace']" element
    # Le niveau n'est pas affiché, et le sponsoring de MyCorp est terminé.
    And I should not see "Sponsor Or"
    And I should not see an "img[alt='MyCorp']" element
    When I follow "Voir les entreprises adhérentes"
    Then I should see "Sponsors Or Helios Aerospace"
    And I should not see "Ils soutiennent l'AFUP"

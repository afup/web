Feature: Site Public - URL avec le front controller /index.php

  Scenario Outline: Une URL en /index.php redirige vers l'URL sans front controller
    Given I do not follow redirects
    When I go to "<url>"
    Then the response status code should be 301
    And the response header "Location" should match "#^(https?://[^/]+)?<location>$#"

    Examples:
      | url                                                | location                                  |
      | /index.php                                         | /                                         |
      | /index.php/                                        | /                                         |
      | /index.php/news/                                   | /news/                                    |
      | /index.php/meetups/?q=&hPP=14&idx=afup_meetups&p=2 | /meetups/\?q=&hPP=14&idx=afup_meetups&p=2 |

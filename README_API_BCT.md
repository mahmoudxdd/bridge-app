# API Déclarations BCT - Documentation

## Vue d'ensemble

Cette API fournit les données de déclarations mensuelles au format BCT (Banque Centrale de Tunisie) complet, conforme aux spécifications officielles pour les bureaux de change.

## Endpoint

```
GET /api/monthly-declarations/test/{bureau_id}
```

## Format de réponse

L'API retourne les déclarations mensuelles avec chaque opération au format BCT complet :

### Structure principale

```json
{
  "success": true,
  "data": [
    {
      "year": 2025,
      "month": 1,
      "month_name": "Janvier",
      "total_operations": 5,
      "total_achats": 2,
      "total_ventes": 3,
      "total_amount_achats": 9750.00,
      "total_amount_ventes": 17175.00,
      "status": "VALIDEE",
      "date_creation": "15/01/2025",
      "date_submission": "16/01/2025",
      "operations": [...]
    }
  ],
  "bureau": {
    "id": 15,
    "code": "0001",
    "name": "Bureau de Change Central Tunis"
  }
}
```

### Format BCT des opérations

Chaque opération contient trois sections :

#### 1. Header (En-tête de déclaration)
```json
"header": {
  "record_type": "E",
  "bureau_identifier": "0001",
  "declaration_period": "012025",
  "cash_balance_counter_value": "000000000003250.000",
  "number_of_entries": "00001"
}
```

#### 2. Detail (Détails de l'opération)
```json
"detail": {
  "record_type": "D",
  "bureau_identifier": "0001",
  "cashier_id": "CAISSIER001",
  "operation_date": "15012025100000",
  "currency_amount": "00000000001000.000",
  "currency_code": "978",
  "currency_denominations": "50",
  "exchange_rate": "003.25000000",
  "dinar_counter_value": "00000003250.000",
  "operation_type": "A0",
  "authorized_intermediary_for_sale": null,
  "authorized_intermediary_for_domiciliation": null,
  "sale_voucher_ia": null,
  "deposit_voucher_ia": null,
  "account_withdrawal_voucher": null,
  "operation_nature_code_av": "4110",
  "operation_nature_code_bp": null,
  "bct_authorization_number": null,
  "bct_authorization_date": null,
  "mission_order_number": null,
  "mission_order_date": null,
  "client_identifier_type": "1",
  "client_identifier_code": "12345678",
  "client_last_name": "DUPONT",
  "client_first_name": "JEAN",
  "country_of_origin_code": "250",
  "client_nationality": "TN",
  "purchase_voucher_number": null,
  "customs_declaration_number": null,
  "customs_declaration_date": null,
  "export_authorization_number": null,
  "initial_sale_voucher": null,
  "initial_sale_intermediary": null,
  "initial_purchase_voucher_nr": null,
  "initial_purchase_intermediary_nr": null
}
```

#### 3. Display (Données d'affichage)
```json
"display": {
  "id": 1,
  "date": "15/01/2025",
  "operation_date": "2025-01-15",
  "operation_number": "OP-2025-001",
  "operation_type": "A0",
  "type_label": "ACHAT DIRECT",
  "currency_code": "978",
  "currency_name": "EUR - Euro",
  "currency_amount": 1000,
  "exchange_rate": 3.25,
  "dinar_counter_value": 3250,
  "client_first_name": "JEAN",
  "client_last_name": "DUPONT",
  "client_name": "JEAN DUPONT",
  "client_identifier_code": "12345678",
  "cashier_id": "CAISSIER001",
  "status": "VALIDEE",
  "created_at": "2025-08-28 12:44:31"
}
```

## Types d'opérations

- **A0** : ACHAT DIRECT
- **A1** : ACHAT AVEC INTERMEDIAIRE
- **V0** : VENTE DIRECTE
- **V1** : VENTE AVEC INTERMEDIAIRE

## Codes devises

- **978** : EUR - Euro
- **840** : USD - Dollar Américain
- **826** : GBP - Livre Sterling

## Statuts des déclarations

- **BROUILLON** : Déclaration en cours de préparation
- **SOUMISE** : Déclaration soumise à la BCT
- **VALIDEE** : Déclaration validée par la BCT
- **REJETEE** : Déclaration rejetée par la BCT

## Interface utilisateur

### Page principale
- Affichage des statistiques (total, soumises, validées, rejetées)
- Tableau des déclarations mensuelles
- Bouton "Opérations" pour voir les détails

### Popup des opérations
- Statistiques du mois sélectionné
- Tableau détaillé des opérations
- Bouton "BCT" pour voir les détails BCT complets
- Bouton "Exporter Format BCT" pour télécharger les données

### Popup des détails BCT
- Affichage complet des données au format BCT
- Sections : En-tête, Détails opération, Informations client, Codes et autorisations

## Fonctionnalités

1. **Consultation** : Visualisation des déclarations et opérations
2. **Détails BCT** : Accès aux données complètes au format BCT
3. **Export** : Téléchargement des données au format JSON BCT
4. **Filtrage** : Filtres par année, statut, devise, type d'opération

## Navigation

La page est accessible via le menu principal sous "Déclarations API" ou directement à l'URL :
```
http://localhost:4204/api-declarations
```

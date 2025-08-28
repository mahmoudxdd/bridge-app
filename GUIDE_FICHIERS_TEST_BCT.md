# Guide des Fichiers de Test BCT

## 📁 **Fichiers Créés pour Tests**

### **1. `fichier-declaration-valide.json`**
- ✅ **Format** : JSON conforme aux spécifications BCT
- ✅ **Structure** : ENTETE (E) + 5 DETAILS (D)
- ✅ **Période** : Janvier 2025 (012025)
- ✅ **Bureau** : 0001
- ✅ **Opérations** : Mix A0, V0, A1, V1

### **2. `fichier-declaration-valide.csv`**
- ✅ **Format** : CSV avec en-têtes de colonnes
- ✅ **Structure** : Même données que le JSON
- ✅ **Séparateur** : Virgule (,)
- ✅ **Encodage** : UTF-8

## 🔍 **Détails des Opérations Incluses**

### **En-tête (ENTETE)**
```json
{
  "record_type": "E",           // Type d'enregistrement ENTETE
  "bureau_identifier": "0001",  // Bureau de change 0001
  "declaration_period": "012025", // Janvier 2025
  "cash_balance_counter_value": "000000000025750.000", // Solde caisse
  "number_of_entries": "00005"  // 5 opérations déclarées
}
```

### **Opérations (DETAILS)**

#### **Opération 1 - Achat Client (A0)**
- **Type** : A0 (Achat auprès d'un client)
- **Devise** : EUR (978) - 1,000.00 €
- **Taux** : 3.250 TND/EUR
- **Montant TND** : 3,250.000 TND
- **Client** : DUPONT Jean (CIN: 12345678)

#### **Opération 2 - Vente Client (V0)**
- **Type** : V0 (Vente à un client)
- **Devise** : USD (840) - 500.00 $
- **Taux** : 3.150 TND/USD
- **Montant TND** : 1,575.000 TND
- **Client** : MARTIN Marie (CIN: 87654321)

#### **Opération 3 - Encaissement Bancaire (A1)**
- **Type** : A1 (Encaissement compte bancaire)
- **Devise** : EUR (978) - 2,000.00 €
- **Taux** : 3.250 TND/EUR
- **Montant TND** : 6,500.000 TND
- **Banque** : BANQUE001
- **Client** : SOCIETE EXEMPLE (RC: 1234567890123)

#### **Opération 4 - Vente Client GBP (V0)**
- **Type** : V0 (Vente à un client)
- **Devise** : GBP (826) - 1,500.00 £
- **Taux** : 4.100 TND/GBP
- **Montant TND** : 6,150.000 TND
- **Client** : BERNARD Paul (CIN: 11223344)

#### **Opération 5 - Versement Bancaire (V1)**
- **Type** : V1 (Versement compte bancaire)
- **Devise** : USD (840) - 3,000.00 $
- **Taux** : 3.150 TND/USD
- **Montant TND** : 9,450.000 TND
- **Banque** : BANQUE002
- **Client** : ENTREPRISE ABC (RC: 9876543210987)

## 🧪 **Comment Tester**

### **1. Via l'Interface Web**
1. Ouvrir `http://localhost:4201`
2. Se connecter à l'application
3. Aller sur **"Validation BCT"** dans le menu
4. Sélectionner le **Bureau 0001**
5. Entrer la **Période 012025**
6. Glisser-déposer le fichier `fichier-declaration-valide.json`
7. Cliquer **"Valider le fichier"**

### **2. Résultats Attendus**
- ✅ **Statut** : VALID (badge vert)
- ✅ **Message** : "Fichier validé avec succès! 5 opérations détectées"
- ✅ **Statistiques** :
  - 5 opérations
  - 26,925.000 TND (montant total)
  - 0 erreur
  - 0 avertissement

### **3. Via API Directe (Test cURL)**
```bash
# 1. Se connecter et récupérer le token
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"password"}'

# 2. Uploader le fichier (remplacer TOKEN par le token reçu)
curl -X POST http://localhost:8000/api/file-validation/upload \
  -H "Authorization: Bearer TOKEN" \
  -F "file=@fichier-declaration-valide.json" \
  -F "bureau_id=1" \
  -F "declaration_period=012025"
```

## 📋 **Validation BCT Incluse**

### **Règles Validées :**
- ✅ **Structure** : ENTETE (E) + DETAILS (D)
- ✅ **Bureau** : 0001 (valide selon référentiel)
- ✅ **Devises** : EUR (978), USD (840), GBP (826)
- ✅ **Types d'opération** : A0, V0, A1, V1
- ✅ **Formats** : Dates (JJMMAAAAHHMISS), Montants (18 digits)
- ✅ **Cohérence** : Nombre d'opérations = nombre déclaré (5)
- ✅ **Clients** : Types d'identifiants valides (1=CIN, 2=RC)

### **Codes Utilisés :**
- **978** : EUR (Euro)
- **840** : USD (Dollar américain)
- **826** : GBP (Livre sterling)
- **250** : France (code pays d'origine)
- **TN** : Tunisie (nationalité)
- **4110, 4210** : Codes nature opération AV
- **5110, 5210** : Codes nature opération BP

## 🎯 **Fichiers Prêts à Utiliser**

Ces fichiers sont **garantis d'être acceptés** par l'API de validation BCT car ils respectent :
- ✅ **Toutes les règles de structure** BCT
- ✅ **Tous les formats de données** requis
- ✅ **Tous les codes de référence** valides
- ✅ **Toutes les validations métier** implémentées

**Vous pouvez maintenant tester l'API de validation BCT avec ces fichiers !** 🚀

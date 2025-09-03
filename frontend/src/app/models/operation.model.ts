export interface Operation {
  id: string;
  date: Date;
  type: 'A0' | 'A1' | 'A2' | 'V0' | 'V1' | 'V2' | 'V3'; // BCT 2025 operation types
  devise: 'EUR' | 'USD' | 'GBP' | 'CHF';
  deviseCode: string; // ISO numeric code (978, 840, etc.)
  montantDevise: number;
  tauxChange?: number; // Optional for some operation types
  montantTND: number;
  clientNom?: string;
  clientPrenom?: string;
  clientCIN?: string;
  clientPasseport?: string;
  clientCarteSejourNumber?: string;
  clientNationalite?: string;
  bureauChangeId: string;
  caissierId: string; // BCT 2025 requirement
  numeroOperation: string;
  coupures: string; // Format: 100*5+50*2+20*1

  // BCT 2025 specific fields
  codeNatureAV?: number; // 1-7 for purchases, 8-11 for sales
  codeNatureBP?: string; // Balance of payments code
  codePaysOrigine?: string;

  // Conditional fields based on operation type
  numeroAutorisationBCT?: string;
  dateAutorisationBCT?: string;
  numeroOrdreMission?: string;
  dateOrdreMission?: string;
  numeroBordereauAchat?: string;
  numeroBordereauVente?: string;
  numeroDeclarationDouane?: string;
  dateDeclarationDouane?: string;
  intermediaireDomiciliataire?: string;
  intermediaireVente?: string;
  bordereauInitialAchat?: string;
  intermediaireBordereauInitial?: string;
  numeroBordereauEmission?: string;
  referenceTransaction?: string;

  statut: 'EN_ATTENTE' | 'ACCEPTEE' | 'DECLAREE' | 'ANNULEE';
  commentaire?: string;
  pieceJustificative?: string;
  createdAt: Date;
  updatedAt: Date;
}

export interface BureauChange {
  id: string;
  nom: string;
  adresse: string;
  ville: string;
  codePostal: string;
  telephone: string;
  email: string;
  numeroLicence: string;
  responsable: string;
  statut: 'ACTIF' | 'INACTIF' | 'SUSPENDU';
  dateCreation: Date;
}

export interface DeclarationMensuelle {
  id: string;
  bureauChangeId: string;
  mois: number;
  annee: number;
  operations: Operation[];
  totalAchats: number;
  totalVentes: number;
  totalOperations: number;
  statut: 'BROUILLON' | 'SOUMISE' | 'ACCEPTEE' | 'REJETEE' | 'VALIDE' | 'INVALIDE';
  dateCreation: Date;
  dateSoumission?: Date;
  dateValidation?: Date;
  commentaireBCT?: string;
  isValidated?: boolean;
  canDownloadPdf?: boolean;
}

export interface FilterCriteria {
  bureauChangeId?: string;
  mois?: number;
  annee?: number;
  devise?: string;
  type?: 'ACHAT' | 'VENTE';
  statut?: string;
  dateDebut?: Date;
  dateFin?: Date;
}

export interface StatistiquesOperations {
  totalOperations: number;
  totalMontantTND: number;
  totalMontantDevise: number;
  repartitionParDevise: { [devise: string]: number };
  repartitionParType: { achat: number; vente: number };
  evolutionMensuelle: { mois: string; montant: number }[];
}

export interface FichierDeclaration {
  id: string;
  nom: string;
  taille: number;
  type: string;
  dateUpload: Date;
  statut: 'EN_ATTENTE' | 'TRAITE' | 'ERREUR' | 'VALIDE';
  bureauChangeId: string;
  mois: number;
  annee: number;
  nombreOperations?: number;
  montantTotal?: number;
  erreurs?: string[];
  operationsImportees?: Operation[];
  dateTraitement?: Date;
}

export interface ResultatImport {
  success: boolean;
  fichier: FichierDeclaration;
  operationsImportees: Operation[];
  erreurs: string[];
  avertissements: string[];
  statistiques: {
    totalLignes: number;
    lignesValides: number;
    lignesErreur: number;
    montantTotal: number;
  };
}

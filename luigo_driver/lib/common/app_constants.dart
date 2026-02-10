import 'dart:io';

import '../db/app_database.dart';
import '../features/language/domain/models/language_listing_model.dart';

class AppConstants {
   static const String title = 'luigo driver';
  static const String baseUrl = 'https://panel.lui-go.com/';
  static String firbaseApiKey = (Platform.isAndroid)
      ? "AIzaSyB9Cz5wgTtnW2pulvfiQXSMrW4I5pXEEwc"
      : "AIzaSyAFnV716fykGk2peLi4eaVskqE0f51O5yw";
  static String firebaseAppId = (Platform.isAndroid)
      ? "1:927536077777:android:9edc3a09ea6f6cd5055ef0"
      : "1:927536077777:ios:6bc976bea4c06d26055ef0";
  static String firebasemessagingSenderId =
  (Platform.isAndroid) ? "927536077777" : "927536077777";
  static String firebaseProjectId =
  (Platform.isAndroid) ? "luigo-83257" : "luigo-83257";

  static String mapKey = (Platform.isAndroid)
      ? 'AIzaSyAIdENhUiOk5Fl4Kea4VzdSuQYxEi3tSmw'
      : 'AIzaSyAFnV716fykGk2peLi4eaVskqE0f51O5yw';
  static const String privacyPolicy = 'https://panel.lui-go.com/privacy';
  static const String termsCondition = 'https://panel.lui-go.com/terms';

  static List<LocaleLanguageList> languageList = [
    LocaleLanguageList(name: 'English', lang: 'en'),
    LocaleLanguageList(name: 'Arabic', lang: 'ar'),
    LocaleLanguageList(name: 'Azerbaijani', lang: 'az'),
    LocaleLanguageList(name: 'French', lang: 'fr'),
    LocaleLanguageList(name: 'Spanish', lang: 'es')
  ];
  static String packageName = '';
  static String signKey = '';
  static const String stripPublishKey = '';
}

bool showBubbleIcon = false;
bool subscriptionSkip = false;
String choosenLanguage = 'en';
String mapType = '';
bool isAppMapChange = false;

AppDatabase db = AppDatabase();
